/**
 * =============================================================================
 * service-head.js
 * =============================================================================
 *
 * STATO: ITERAZIONE 4 / 8 (+ Normalizer completato in anticipo, richiesto dai test)
 *   [x] 1. Refactoring completo di OpenData (architettura a moduli)
 *   [x] 2. Loader, Registry e Cache
 *   [x] 3. Normalizer e gestione GeoJSON + strutture raggruppate dichiarative
 *   [x] 4. Filter Engine                       (operatori completi + query string)
 *   [ ] 5. Sort Engine e Limit Engine          (presente come stub passthrough)
 *   [ ] 6. Statistics                          (versione base gia' funzionante)
 *   [ ] 7. Integrazione finale con ServiceHead (compatibilita' gia' garantita)
 *   [ ] 8. Pulizia finale, ottimizzazione e documentazione
 *
 * -----------------------------------------------------------------------------
 * AGGIUNTA IN QUESTA VERSIONE: "Ultimo aggiornamento" generico (#last_update)
 * -----------------------------------------------------------------------------
 * Ogni servizio puo' dichiarare in services.json un campo facoltativo:
 *
 *   "lastUpdate": {
 *     "alias": "dataset-x",          // alias di un dataset gia' dichiarato
 *     "field": "generated_at",       // 1) prova prima una data diretta qui
 *     "recordsPath": "giorni.*.interventi",  // 2) fallback: calcola la piu'
 *     "dateField": "date-add-plan"            //    recente tra questi record
 *   }
 *
 * "field" si adatta automaticamente alla forma del dato scaricato:
 *   - dato = OGGETTO (es. "plan": generated_at in cima al file)  legge la
 *     proprieta' direttamente (dot notation con getPath).
 *   - dato = ARRAY  legge il campo da ciascun record e prende il piu' recente.
 *     Questo e' il caso tipico di una pagina "scheda" (type: "sheet"): se il
 *     dataset usato per lastUpdate ha gia' un filtro "source: query,
 *     parameter: obj_id" dichiarato tra i suoi "filters" (stesso identico
 *     meccanismo dei dataset normali, applicato automaticamente da
 *     OpenData.getData), qui arriva gia' il solo record corrispondente
 *     all'obj_id corrente, e "field" ne legge la data direttamente.
 *
 * ServiceHead scarica quel dataset (via OpenData.getData, silenziosamente:
 * un fallimento qui non deve compromettere il resto della testata) e popola
 * #last_update con "Ultimo aggiornamento GG Mmm AAAA".
 *
 * Questo e' l'UNICO punto che scrive #last_update su tutte le pagine servizio,
 * incluse quelle con un widget dedicato (es. MaintenanceWorks su
 * "cerca-manutenzioni"): la stessa identica logica di calcolo che prima viveva
 * duplicata in adaptPlan() e' ora esprimibile qui tramite "recordsPath" +
 * "dateField" applicati al dato GREZZO del dataset (prima di qualunque
 * adattamento CKAN->componente), quindi non c'e' piu' bisogno di duplicarla.
 * -----------------------------------------------------------------------------
 * AGGIUNTA: dataset "is_infoGroup" per le pagine "sheet"
 * -----------------------------------------------------------------------------
 * Un dataset di una pagina "sheet" puo' dichiarare in services.json:
 *
 *   "is_infoGroup": true,
 *   "infoGroupPosition": 1
 *
 * Questi dataset NON entrano nella lista "dataset usati" standard (quella
 * mostrata nel modale #modalDataset): sono destinati a essere renderizzati
 * come schede informative da uno script esterno (es. info-group.js).
 * ServiceHead si limita a filtrarli, ordinarli per "infoGroupPosition" e
 * pubblicarli (vedi resolveInfoGroupDatasets / P.exposeInfoGroups) tramite
 * "window.serviceHeadInfoGroups" e l'evento "serviceHead:infoGroupsReady".
 * La feature e' attiva SOLO quando rec.type === "sheet": su "service" i
 * dataset con "is_infoGroup" (se mai presenti per errore) vengono ignorati.
 * -----------------------------------------------------------------------------
 * AGGIUNTA: "categoria" dell'oggetto scheda (#categoryOBJ)
 * -----------------------------------------------------------------------------
 * Una pagina "sheet" puo' dichiarare in services.json un campo facoltativo:
 *
 *   "category": {
 *     "alias": "status",     // alias di un dataset gia' dichiarato tra i "datasets"
 *     "field": "specie"      // campo da leggere nel record risolto per l'obj_id corrente
 *   }
 *
 * Il dataset referenziato ha tipicamente gia' il filtro "source: query,
 * parameter: obj_id" tra i suoi "filters" (stesso meccanismo di titleDataset
 * e lastUpdate): OpenData.getData lo applica automaticamente, quindi qui
 * arriva gia' il solo record dell'oggetto corrente e "field" ne legge il
 * valore direttamente. Il risultato viene scritto come testo dentro
 * <span id="categoryOBJ">.
 *
 * Attiva SOLO per rec.type === "sheet": su "service" "category" (se mai
 * dichiarato per errore) viene ignorato. Fallimento silenzioso su qualunque
 * errore (rete, alias assente, campo mancante): lo span resta vuoto, non
 * deve mai bloccare o rompere il resto della testata.
 * =============================================================================
 */
(function () {
  'use strict';

  /* ===========================================================================
   * SEZIONE: HELPERS
   * ===========================================================================
   * Funzioni di utilita' generiche, senza stato, usate da tutto il file.
   */

  function $(id) { return document.getElementById(id); }

  // escape HTML di base per evitare injection quando inseriamo testo nel DOM
  function esc(s) {
    var d = document.createElement('div');
    d.textContent = s == null ? '' : s;
    return d.innerHTML;
  }

  function sprite(id) { return BASE_URL + 'assets/dist/svg/sprites.svg#' + id; }

  // Promise-based sleep, usato dal Loader per il backoff tra i tentativi
  function delay(ms) { return new Promise(function (res) { setTimeout(res, ms); }); }

  // shallow-merge di piu' oggetti in "target" (come Object.assign, compatibile ES6 puro)
  function assign(target) {
    for (var i = 1; i < arguments.length; i++) {
      var src = arguments[i];
      if (!src) continue;
      for (var k in src) {
        if (Object.prototype.hasOwnProperty.call(src, k)) target[k] = src[k];
      }
    }
    return target;
  }

  function icon(id, cls) {
    return '<svg style="fill: black;" class="icon' + (cls ? ' ' + cls : '') + '"><use href="' + sprite(id) + '"></use></svg>';
  }

  // ---- helper di data, usati sia da "Ultimo aggiornamento" sia (in futuro)
  // da qualunque punto della testata che debba mostrare una data leggibile ----

  var MONTHS_SHORT = ['Gen', 'Feb', 'Mar', 'Apr', 'Mag', 'Giu', 'Lug', 'Ago', 'Set', 'Ott', 'Nov', 'Dic'];

  // estrae {y,mo,d,iso} da una stringa che contiene una data YYYY-M-D (ignora l'ora),
  // oppure null se non valida. Cosi' fmtDate non produce mai "NaN".
  function ymd(value) {
    if (value == null) return null;
    var m = String(value).match(/(\d{4})-(\d{1,2})-(\d{1,2})/);
    if (!m) return null;
    var y = +m[1], mo = +m[2], d = +m[3];
    if (!mo || mo > 12 || !d || d > 31) return null;
    return { y: y, mo: mo, d: d, iso: m[1] + '-' + String(mo).padStart(2, '0') + '-' + String(d).padStart(2, '0') };
  }
  function fmtDate(value) {
    var p = ymd(value);
    if (!p) return '';
    return String(p.d).padStart(2, '0') + ' ' + MONTHS_SHORT[p.mo - 1] + ' ' + p.y;
  }

  // lettura di un valore seguendo un percorso a punti SENZA jolly (es. "a.b.c")
  function getPath(obj, path) {
    if (!path) return obj;
    var parts = path.split('.');
    var value = obj;
    for (var i = 0; i < parts.length; i++) {
      if (value == null) return undefined;
      value = value[parts[i]];
    }
    return value;
  }

  // raccoglie tutti i valori di "dateField" nei record raggiunti da un
  // "recordsPath" con UN segmento jolly "*" (stesso pattern del Normalizer
  // di OpenData, usato qui in sola lettura: non serve ricostruire nulla)
  function collectDatesFromPath(raw, recordsPath, dateField) {
    var parts = recordsPath.split('.'), starIndex = parts.indexOf('*');
    if (starIndex === -1) return [];
    var container = getPath(raw, parts.slice(0, starIndex).join('.'));
    var afterPath = parts.slice(starIndex + 1).join('.');
    var dates = [];
    if (container && typeof container === 'object') {
      Object.keys(container).forEach(function (key) {
        var records = afterPath ? getPath(container[key], afterPath) : container[key];
        if (Array.isArray(records)) {
          records.forEach(function (r) {
            if (r && r[dateField] != null) dates.push(r[dateField]);
          });
        }
      });
    }
    return dates;
  }

  // calcola la data ISO da mostrare per "lastUpdate", secondo services.json:
  // 1) "field" come data diretta:
  //    - se il dato grezzo e' un oggetto (es. "plan": generated_at in cima al
  //      file), legge la proprieta' con getPath (dot notation)
  //    - se il dato grezzo e' un array (tipico di una pagina "scheda" con un
  //      dataset filtrato per obj_id via query string: OpenData.getData
  //      applica gia' quel filtro automaticamente, quindi qui arriva gia'
  //      il solo record  o i pochi record  che interessano), legge il
  //      campo direttamente da ciascun record e prende il piu' recente
  // 2) fallback "recordsPath"+"dateField": la piu' recente tra i valori di
  //    "dateField" nei record raggiunti da "recordsPath" (dato raggruppato)
  function computeLastUpdateIso(raw, cfg) {
    if (!cfg) return null;

    if (cfg.field) {
      if (Array.isArray(raw)) {
        var latestFromArray = '';
        raw.forEach(function (item) {
          var p = ymd(item && item[cfg.field]);
          if (p && p.iso > latestFromArray) latestFromArray = p.iso;
        });
        if (latestFromArray) return latestFromArray;
      } else {
        var direct = ymd(getPath(raw, cfg.field));
        if (direct) return direct.iso;
      }
    }

    if (cfg.recordsPath && cfg.dateField) {
      var latestIso = '';
      collectDatesFromPath(raw, cfg.recordsPath, cfg.dateField).forEach(function (v) {
        var p = ymd(v);
        if (p && p.iso > latestIso) latestIso = p.iso;
      });
      if (latestIso) return latestIso;
    }

    return null;
  }

  /* ===========================================================================
   * SEZIONE: ALERT
   * ===========================================================================
   * Gestione del box di alert generico del servizio (#alertMessageService).
   * Usato sia da OpenData (per segnalare errori di rete) sia da ServiceHead
   * (per mostrare l'alert editoriale definito in services.json).
   */

  var ALERT_BOX_ID = 'alertMessageService';

  function showServiceAlert(type, text) {
    var box = $(ALERT_BOX_ID);
    if (!box) return;

    // rimuovo solo eventuali classi "alert-*" precedenti, non tocco le altre
    box.className = box.className.replace(/\balert-\S+/g, '').trim();
    if (box.className.indexOf('alert') === -1) box.classList.add('alert');
    box.classList.add('alert-' + (type || 'info'));

    box.innerHTML =
      '<div>' + esc(text || '') + '</div>' +
      '<div id="elementInnerAlert"></div>';

    box.style.display = '';
  }

  function hideServiceAlert() {
    var box = $(ALERT_BOX_ID);
    if (!box) return;

    box.style.display = 'none';
    box.className = box.className.replace(/\balert-\S+/g, '').trim();
    box.innerHTML = '';
  }

  /* ===========================================================================
   * SEZIONE: PAGE LOADER (spinner globale di caricamento pagina)
   * ===========================================================================
   * Spinner inserito dentro il contenitore gia' presente in HTML
   * <div id="spinnerLoadService">, mostrato non appena questo script viene
   * eseguito (prima ancora di DOMContentLoaded) e rimosso quando i controlli
   * sul servizio opendata sono terminati: fetch di services.json + probe di
   * raggiungibilita' CKAN sul primo dataset + calcolo di "Ultimo aggiornamento".
   * Se la pagina non e' una pagina servizio (nessun #service-head), non c'e'
   * nulla da attendere e lo spinner viene rimosso subito al DOMContentLoaded.
   *
   * NOTA UI: per farlo diventare un overlay bianco a schermo intero (invece
   * che una piccola colonna), sposta il div #spinnerLoadService come primo
   * figlio del wrapper centrale della pagina (es. <main>) e applica:
   *
   *   #page-main { position: relative; min-height: 60vh; }
   *   .page-loader-overlay { position: absolute; inset: 0; z-index: 1000;
   *     background: #fff; display: flex; align-items: center; justify-content: center; }
   *   .page-loader-overlay:empty { display: none; }
   *
   * Il JS qui sotto non cambia: continua a fare innerHTML = '...' / ''.
   */
  var PAGE_LOADER_CONTAINER_ID = 'spinnerLoadService';

  var PAGE_LOADER_HTML =
      '<div class="progress-spinner progress-spinner-active">'
    + '  <span class="visually-hidden">Caricamento in corso...</span>'
    + '</div>';

  function showPageLoader() {
    var container = $(PAGE_LOADER_CONTAINER_ID);
    if (container) {
      container.innerHTML = PAGE_LOADER_HTML;
      return;
    }
    // il contenitore non esiste ancora nel DOM (script eseguito prima che
    // <body> sia stato parsato): riprovo al DOMContentLoaded.
    document.addEventListener('DOMContentLoaded', function () {
      var c = $(PAGE_LOADER_CONTAINER_ID);
      if (c) c.innerHTML = PAGE_LOADER_HTML;
    }, { once: true });
  }

  function hidePageLoader() {
  	var container = $(PAGE_LOADER_CONTAINER_ID);
  	if (container) container.innerHTML = '';

  	// doppio rAF: garantisce che il browser abbia già dipinto lo stato
  	// "opacity:0 / traslato" prima di far partire l'animazione
  	requestAnimationFrame(function () {
    		requestAnimationFrame(function () {
      			document.documentElement.classList.add('is-ready');
    		});
  	});
   }

  showPageLoader(); // mostrato subito, al parsing dello script

  /* ===========================================================================
   * SEZIONE: OPENDATA
   * ===========================================================================
   * Framework riutilizzabile per il consumo di dataset CKAN (JSON/GeoJSON)
   * direttamente dal browser, senza alcuna dipendenza da un proxy server.
   */

  var OpenData = (function () {

    /* --------------------------------------------------------------------- *
     * MODULO: Config
     * --------------------------------------------------------------------- */
    var Config = (function () {

      var DEFAULTS = {
        servicesUrl: null,
        retries: 3,
        retryDelay: 700,
        backoff: 2,
        timeout: 12000,
        cache: true,
        errorText: 'Servizio opendata non disponibile al momento. Riprova piu tardi.'
      };

      var current = assign({}, DEFAULTS);

      function defaultServicesUrl() {
        console.warn('[OpenData] data-url non fornito sul div #service-head (o servicesUrl non configurato)  uso fallback: assets/data/services.json');
        return BASE_URL + 'assets/data/services.json';
      }

      function configure(opts) {
        current = assign({}, current, opts || {});
        return current;
      }

      function get() { return current; }

      function servicesUrl(explicitUrl) {
        return explicitUrl || current.servicesUrl || defaultServicesUrl();
      }

      return {
        configure: configure,
        get: get,
        servicesUrl: servicesUrl
      };
    })();

    /* --------------------------------------------------------------------- *
     * MODULO: Registry
     * --------------------------------------------------------------------- */
    var Registry = (function () {

      var datasets = {};

      function register(list) {
        (list || []).forEach(function (d) {
          if (d && d.alias) datasets[d.alias] = d;
        });
      }

      function get(alias) { return datasets[alias] || null; }
      function has(alias) { return Object.prototype.hasOwnProperty.call(datasets, alias); }
      function aliases() { return Object.keys(datasets); }
      function clear() { datasets = {}; }

      function findService(list, serviceId) {
        var rec = list.find(function (r) { return r.id === serviceId; });
        if (rec) return rec;
        return list.find(function (r) {
          var m = /[?&](?:service|sheet)=([^&]+)/.exec(r.link || '');
          return m && decodeURIComponent(m[1]) === serviceId;
        }) || null;
      }

      return {
        register: register,
        get: get,
        has: has,
        aliases: aliases,
        clear: clear,
        findService: findService
      };
    })();

    /* --------------------------------------------------------------------- *
     * MODULO: Loader
     * --------------------------------------------------------------------- */
    var Loader = (function () {

      function fetchWithTimeout(url, init, timeout) {
        if (typeof AbortController === 'undefined') return fetch(url, init);

        var ctrl = new AbortController();
        var timer = setTimeout(function () { ctrl.abort(); }, timeout);
        var merged = assign({ signal: ctrl.signal }, init || {});

        return fetch(url, merged).then(
          function (r) { clearTimeout(timer); return r; },
          function (e) { clearTimeout(timer); throw e; }
        );
      }

      function isLikelyCspOrCorsError(err) {
        var msg = (err && err.message) || '';
        return /NetworkError|Failed to fetch|Load failed/i.test(msg);
      }

      function attempt(url, init, cfg, n) {
        n = n || 1;
        return fetchWithTimeout(url, init, cfg.timeout)
          .then(function (r) {
            if (!r.ok) throw new Error('HTTP ' + r.status + ' (' + url + ')');
            return r;
          })
          .catch(function (err) {
            if (isLikelyCspOrCorsError(err)) {
              console.warn(
                '[OpenData:Loader] "' + url + '" sembra bloccato da CSP/CORS (non da un problema di rete): ' +
                'salto i retry su questo endpoint e passo al prossimo, se presente nel fallback.'
              );
              throw err;
            }

            if (n >= cfg.retries) throw err;
            var wait = cfg.retryDelay * Math.pow(cfg.backoff, n - 1);
            console.warn('[OpenData:Loader] tentativo ' + n + '/' + cfg.retries + ' fallito su ' + url + ': ' + err.message + '  riprovo tra ' + wait + 'ms');
            return delay(wait).then(function () { return attempt(url, init, cfg, n + 1); });
          });
      }

      function fetchFirstAvailable(endpoints, init, cfg) {
        var list = [].concat(endpoints).filter(Boolean);
        var lastErr = new Error('[OpenData:Loader] nessun endpoint disponibile');

        function next(i) {
          if (i >= list.length) throw lastErr;
          return attempt(list[i], init, cfg).catch(function (err) {
            lastErr = err;
            return next(i + 1);
          });
        }

        return Promise.resolve().then(function () { return next(0); });
      }

      function fetchJson(endpoints, init, cfg) {
        return fetchFirstAvailable(endpoints, init, cfg)
          .then(function (response) {
            return response.json().then(function (data) {
              return { data: data };
            });
          });
      }

      return {
        fetchJson: fetchJson,
        fetchFirstAvailable: fetchFirstAvailable
      };
    })();

    /* --------------------------------------------------------------------- *
     * MODULO: Cache
     * --------------------------------------------------------------------- */
    var Cache = (function () {

      var store = {};

      function isEnabledFor(datasetDef) {
        if (datasetDef && Object.prototype.hasOwnProperty.call(datasetDef, 'cache')) {
          return !!datasetDef.cache;
        }
        return !!Config.get().cache;
      }

      function has(alias) { return Object.prototype.hasOwnProperty.call(store, alias); }
      function get(alias) { return store[alias]; }
      function set(alias, promise) { store[alias] = promise; }

      function invalidate(alias) {
        if (alias) delete store[alias];
        else store = {};
      }

      return {
        isEnabledFor: isEnabledFor,
        has: has,
        get: get,
        set: set,
        invalidate: invalidate
      };
    })();

    /* --------------------------------------------------------------------- *
     * MODULO: Normalizer
     * --------------------------------------------------------------------- */
    var Normalizer = (function () {

      function nGetPath(obj, path) {
        if (!path) return obj;
        var parts = path.split('.');
        var value = obj;
        for (var i = 0; i < parts.length; i++) {
          if (value == null) return undefined;
          value = value[parts[i]];
        }
        return value;
      }

      function setPath(obj, path, value) {
        if (!path) return;
        var parts = path.split('.');
        var target = obj;
        for (var i = 0; i < parts.length - 1; i++) {
          if (target[parts[i]] == null) target[parts[i]] = {};
          target = target[parts[i]];
        }
        target[parts[parts.length - 1]] = value;
      }

      function hasGroupedPath(datasetDef) {
        return !!(datasetDef && typeof datasetDef.recordsPath === 'string' && datasetDef.recordsPath.indexOf('*') !== -1);
      }

      function splitRecordsPath(recordsPath) {
        var parts = recordsPath.split('.');
        var starIndex = parts.indexOf('*');
        return {
          beforePath: parts.slice(0, starIndex).join('.'),
          afterPath: parts.slice(starIndex + 1).join('.')
        };
      }

      function flattenGrouped(raw, datasetDef) {
        var path = splitRecordsPath(datasetDef.recordsPath);
        var groupsContainer = nGetPath(raw, path.beforePath);
        var flat = [];

        if (groupsContainer && typeof groupsContainer === 'object') {
          Object.keys(groupsContainer).forEach(function (groupKey) {
            var group = groupsContainer[groupKey];
            var records = path.afterPath ? nGetPath(group, path.afterPath) : group;
            if (!Array.isArray(records)) return;

            records.forEach(function (record) {
              var withGroupKey = assign({}, record);
              if (datasetDef.groupKeyField && !(datasetDef.groupKeyField in withGroupKey)) {
                withGroupKey[datasetDef.groupKeyField] = groupKey;
              }
              flat.push(withGroupKey);
            });
          });
        }

        return flat;
      }

      function rebuildGrouped(raw, workingArray, datasetDef) {
        var path = splitRecordsPath(datasetDef.recordsPath);
        var groupKeyField = datasetDef.groupKeyField;

        var result = JSON.parse(JSON.stringify(raw));
        var groupsContainer = nGetPath(result, path.beforePath);

        if (!groupsContainer || typeof groupsContainer !== 'object') return result;

        Object.keys(groupsContainer).forEach(function (groupKey) {
          var recordsForGroup = groupKeyField
            ? workingArray.filter(function (r) { return String(r[groupKeyField]) === String(groupKey); })
            : [];

          var cleanRecords = recordsForGroup.map(function (r) {
            var copy = assign({}, r);
            if (groupKeyField) delete copy[groupKeyField];
            return copy;
          });

          if (path.afterPath) {
            setPath(groupsContainer[groupKey], path.afterPath, cleanRecords);
          } else {
            groupsContainer[groupKey] = cleanRecords;
          }

          if (datasetDef.groupCountField) {
            groupsContainer[groupKey][datasetDef.groupCountField] = cleanRecords.length;
          }
        });

        return result;
      }

      function toWorkingArray(raw, datasetDef) {
        if (hasGroupedPath(datasetDef)) return flattenGrouped(raw, datasetDef);
        if (Array.isArray(raw)) return raw;
        if (raw && raw.type === 'FeatureCollection' && Array.isArray(raw.features)) return raw.features;
        return raw;
      }

      function rebuild(originalRaw, workingArray, datasetDef) {
        if (hasGroupedPath(datasetDef)) return rebuildGrouped(originalRaw, workingArray, datasetDef);

        if (originalRaw && originalRaw.type === 'FeatureCollection') {
          return assign({}, originalRaw, { features: workingArray });
        }

        return workingArray;
      }

      return {
        toWorkingArray: toWorkingArray,
        rebuild: rebuild
      };
    })();

    /* --------------------------------------------------------------------- *
     * MODULO: FilterEngine
     * --------------------------------------------------------------------- */
    var FilterEngine = (function () {

      function getQueryParam(name) {
        try {
          var params = new URLSearchParams(window.location.search);
          return params.has(name) ? params.get(name) : null;
        } catch (e) {
          return null;
        }
      }

      function resolveFilterValue(filterDef) {
        if (filterDef.source === 'query') return getQueryParam(filterDef.parameter);
        return Object.prototype.hasOwnProperty.call(filterDef, 'value') ? filterDef.value : null;
      }

      function getFieldValue(record, field) {
        if (!record || !field) return undefined;
        if (Object.prototype.hasOwnProperty.call(record, field)) return record[field];
        var parts = field.split('.');
        var value = record;
        for (var i = 0; i < parts.length; i++) {
          if (value == null) return undefined;
          value = value[parts[i]];
        }
        return value;
      }

      var OPERATORS = {
        '=':          function (a, b) { return a == b; },
        '!=':         function (a, b) { return a != b; },
        '>':          function (a, b) { return Number(a) > Number(b); },
        '>=':         function (a, b) { return Number(a) >= Number(b); },
        '<':          function (a, b) { return Number(a) < Number(b); },
        '<=':         function (a, b) { return Number(a) <= Number(b); },
        'contains':   function (a, b) { return String(a == null ? '' : a).toLowerCase().indexOf(String(b).toLowerCase()) !== -1; },
        'startsWith': function (a, b) { return String(a == null ? '' : a).toLowerCase().indexOf(String(b).toLowerCase()) === 0; },
        'endsWith':   function (a, b) {
          var sa = String(a == null ? '' : a).toLowerCase(), sb = String(b).toLowerCase();
          return sa.length >= sb.length && sa.slice(sa.length - sb.length) === sb;
        },
        'in':         function (a, b) { return [].concat(b).some(function (v) { return v == a; }); },
        'notIn':      function (a, b) { return ![].concat(b).some(function (v) { return v == a; }); },
        'isNull':     function (a) { return a === null || a === undefined || a === ''; },
        'isNotNull':  function (a) { return !(a === null || a === undefined || a === ''); }
      };

      function matchesFilter(record, filterDef) {
        var op = OPERATORS[filterDef.operator];
        if (!op) {
          console.warn('[OpenData:FilterEngine] operatore non riconosciuto: "' + filterDef.operator + '"  filtro ignorato');
          return true;
        }

        if (filterDef.operator === 'isNull' || filterDef.operator === 'isNotNull') {
          return op(getFieldValue(record, filterDef.field));
        }

        var filterValue = resolveFilterValue(filterDef);

        if (filterDef.source === 'query' && filterValue === null) return true;

        return op(getFieldValue(record, filterDef.field), filterValue);
      }

      function apply(records, filters) {
        if (!Array.isArray(records) || !filters || !filters.length) return records;
        return records.filter(function (record) {
          return filters.every(function (filterDef) { return matchesFilter(record, filterDef); });
        });
      }

      return { apply: apply };
    })();

    /* --------------------------------------------------------------------- *
     * MODULO: SortEngine (stub)
     * --------------------------------------------------------------------- */
    var SortEngine = (function () {
      function apply(records, sortDef) {
        return records;
      }
      return { apply: apply };
    })();

    /* --------------------------------------------------------------------- *
     * MODULO: LimitEngine (stub)
     * --------------------------------------------------------------------- */
    var LimitEngine = (function () {
      function apply(records, limit) {
        return records;
      }
      return { apply: apply };
    })();

    /* --------------------------------------------------------------------- *
     * MODULO: Statistics
     * --------------------------------------------------------------------- */
    var Statistics = (function () {

      var info = {};

      function record(alias, stats) {
        info[alias] = assign({}, info[alias], stats);
      }

      function get(alias) { return info[alias] ? assign({}, info[alias]) : null; }

      return { record: record, get: get };
    })();

    /* --------------------------------------------------------------------- *
     * API PUBBLICA
     * --------------------------------------------------------------------- */

    var errorHandlers = [];
    var errorShown = false;
    var servicesPromise = null;

    function configure(opts) { Config.configure(opts); return api; }

    function onError(fn) {
      if (typeof fn === 'function') errorHandlers.push(fn);
      return api;
    }

    function emitError(err, context) {
      errorShown = true;
      showServiceAlert('danger', Config.get().errorText);
      errorHandlers.forEach(function (fn) {
        try { fn(err, context); } catch (e) { /* un handler difettoso non deve bloccare gli altri */ }
      });
    }

    function register(datasetList) { Registry.register(datasetList); return api; }
    function get(alias) { return Registry.get(alias); }
    function aliases() { return Registry.aliases(); }

    function loadServices(url) {
      var target = Config.servicesUrl(url);
      if (!servicesPromise) {
        servicesPromise = Loader.fetchJson([target], null, Config.get())
          .then(function (result) { return result.data; })
          .catch(function (err) { servicesPromise = null; throw err; });
      }
      return servicesPromise;
    }

    function loadService(serviceId, url) {
      return loadServices(url).then(function (list) {
        var rec = Registry.findService(list || [], serviceId);
        if (rec && rec.datasets) Registry.register(rec.datasets);
        return rec;
      });
    }

    function getData(alias, opts) {
      opts = opts || {};
      var ds = Registry.get(alias);

      if (!ds) return Promise.reject(new Error('[OpenData] alias sconosciuto: ' + alias));
      if (!ds.fetch) return Promise.reject(new Error('[OpenData] nessun endpoint "fetch" per: ' + alias));

      var cacheEnabled = Cache.isEnabledFor(ds);
      if (cacheEnabled && Cache.has(alias)) {
        Statistics.record(alias, { source: 'cache' });
        return Cache.get(alias);
      }

      var cfg = assign({}, Config.get(), opts.config || {});

      var promise = Loader.fetchJson(ds.fetch, opts.init, cfg)
        .then(function (result) {

          var working = Normalizer.toWorkingArray(result.data, ds);
          working = FilterEngine.apply(working, ds.filters);
          working = SortEngine.apply(working, ds.sort);
          working = LimitEngine.apply(working, ds.limit);
          var finalData = Normalizer.rebuild(result.data, working, ds);

          Statistics.record(alias, {
            recordCount: Array.isArray(working) ? working.length : null,
            source: 'network',
            timestamp: Date.now()
          });

          console.log('%c[OpenData] "' + alias + '" OK', 'color:#16794a');
          return finalData;
        })
        .catch(function (err) {
          if (cacheEnabled) Cache.invalidate(alias);
          console.error('%c[OpenData] "' + alias + '" FALLITO', 'color:#b81e1e', '\n  motivo:', err.message);
          if (opts.silent !== true) emitError(err, { phase: 'getData', alias: alias });
          throw err;
        });

      if (cacheEnabled) Cache.set(alias, promise);
      return promise;
    }

    function refresh(alias, opts) {
      Cache.invalidate(alias);
      return getData(alias, opts);
    }

    function getInfo(alias) { return Statistics.get(alias); }

    function probe(opts) {
      opts = opts || {};
      var keys = opts.aliases || aliases();
      if (!keys.length) return Promise.resolve({ ok: true, results: [], failed: [] });

      console.log('[OpenData] verifica raggiungibilita CKAN, dataset in prova:', keys.join(', '));

      var jobs = keys.map(function (alias) {
        return getData(alias, { silent: true, config: opts.config, init: opts.init }).then(
          function (data) { return { alias: alias, ok: true, data: data }; },
          function (err) { return { alias: alias, ok: false, error: err }; }
        );
      });

      return Promise.all(jobs).then(function (results) {
        var failed = results.filter(function (r) { return !r.ok; });
        var requireAll = opts.requireAll !== false;
        var ok = requireAll ? failed.length === 0 : failed.length < results.length;

        if (ok) {
          console.log('%c[OpenData] CKAN RAGGIUNGIBILE ' + (results.length - failed.length) + '/' + results.length + ' dataset OK', 'color:#fff;background:#16794a;padding:2px 6px;border-radius:3px');
        } else {
          console.error('%c[OpenData] CKAN NON RAGGIUNGIBILE ' + failed.length + '/' + results.length + ' dataset KO', 'color:#fff;background:#b81e1e;padding:2px 6px;border-radius:3px');
          failed.forEach(function (r) { console.error('  "' + r.alias + '":', r.error && r.error.message); });
        }

        if (!ok) emitError(failed[0] && failed[0].error, { phase: 'probe', failed: failed });
        else if (errorShown) { hideServiceAlert(); errorShown = false; }

        return { ok: ok, results: results, failed: failed };
      });
    }

    var api = {
      configure: configure,
      onError: onError,

      register: register,
      get: get,
      aliases: aliases,

      loadServices: loadServices,
      loadService: loadService,
      getData: getData,
      refresh: refresh,
      getInfo: getInfo,
      probe: probe,

      findService: Registry.findService,

      showAlert: showServiceAlert,
      hideAlert: hideServiceAlert,

      _config: function () { return Config.get(); }
    };

    return api;
  })();

  window.OpenData = OpenData;

  (function configureOpenDataEarly() {
    var cfgDiv = document.getElementById('service-head');
    if (cfgDiv && cfgDiv.dataset.url) {
      OpenData.configure({ servicesUrl: cfgDiv.dataset.url });
    }
  })();

  /* ===========================================================================
   * SEZIONE: SERVICEHEAD
   * ===========================================================================
   * Rendering della testata servizio (titolo, sottotitolo, ultimo aggiornamento,
   * alert, lista dataset + modale descrizione).
   */

  var INFO_MODAL_ID = 'infoServiceModal';

  var ALLOWED_DESC_TAGS = { p: 1, b: 1, i: 1, strong: 1, em: 1, h3: 1, h4: 1, span: 1, ul: 1, li: 1, br: 1 };

  function renderDescriptionBlocks(items) {
    return (items || []).map(function (item) {
      if (!item) return '';
      return Object.keys(item).map(function (tag) {
        var safeTag = ALLOWED_DESC_TAGS[tag] ? tag : 'p';
        return '<' + safeTag + '>' + esc(item[tag]) + '</' + safeTag + '>';
      }).join('');
    }).join('');
  }

  function buildInfoModal(descItems) {
    var modal = document.createElement('div');
    modal.className = 'modal fade';
    modal.id = INFO_MODAL_ID;
    modal.setAttribute('tabindex', '-1');
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-labelledby', 'ModalInfoTitle');
    modal.innerHTML =
        '<div class="modal-dialog" role="document">'
      + '  <div class="modal-content">'
      + '    <div class="modal-header">'
      + '      <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Chiudi finestra modale">'
      +          icon('it-close')
      + '      </button>'
      + '    </div>'
      + '    <div class="callout callout-more note">'
      + '      <div id="titleDescriptioModal" class="callout-title">'
      + '        <span style="color: #06c;">Descrizione</span>'
      + '      </div>'
      +        renderDescriptionBlocks(descItems)
      + '    </div>'
      + '    <div class="modal-footer modal-footer-shadow">'
      + '      <button class="btn btn-outline-primary btn-sm" type="button" data-bs-dismiss="modal">Chiudi</button>'
      + '    </div>'
      + '  </div>'
      + '</div>';
    return modal;
  }

  function removeInfoModal() {
    var m = $(INFO_MODAL_ID);
    if (m) m.remove();
  }

  function datasetTrigger() { return document.querySelector('[data-bs-target="#modalDataset"]'); }

  function toggleDatasetTrigger(visible) {
    var trig = datasetTrigger();
    if (trig) {
      var li = trig.closest('li');
      (li || trig).style.display = visible ? '' : 'none';
    }
  }

  function removeDatasetUI() {
    toggleDatasetTrigger(false);
    var modal = $('modalDataset');
    if (modal) modal.remove();
  }

  // -----------------------------------------------------------------------
  // Dataset "is_infoGroup": selezione e ordinamento (solo pagine "sheet")
  // -----------------------------------------------------------------------
  // Filtra rec.datasets tenendo solo quelli con "is_infoGroup": true e li
  // ordina per "infoGroupPosition" crescente. Chi non ha una posizione
  // valida (non numerica) finisce in coda, nell'ordine originale tra loro
  // (Array.prototype.sort di V8 e' stabile). Attivo SOLO per rec.type === 'sheet'.
  function resolveInfoGroupDatasets(rec) {
    if (!rec || rec.type !== 'sheet' || !Array.isArray(rec.datasets)) return [];

    return rec.datasets
      .filter(function (d) { return d && d.is_infoGroup === true; })
      .slice() // non tocco l'array originale di rec.datasets
      .sort(function (a, b) {
        var pa = Number.isFinite(a.infoGroupPosition) ? a.infoGroupPosition : Infinity;
        var pb = Number.isFinite(b.infoGroupPosition) ? b.infoGroupPosition : Infinity;
        return pa - pb;
      });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var cfg = $('service-head');
    if (!cfg) { hidePageLoader(); return; }
    new ServiceHead(cfg).init();
  });

  function ServiceHead(cfg) {
    this.service = cfg.dataset.service || '';
    this.url = cfg.dataset.url || '';
  }

  var P = ServiceHead.prototype;

  P.renderInfo = function (rec, titleEl) {
    removeInfoModal();
    var items = rec && rec.descriptiion;
    if (!items || !items.length || !titleEl) return;

    var a = document.createElement('a');
    a.setAttribute('data-bs-toggle', 'modal');
    a.setAttribute('data-bs-target', '#' + INFO_MODAL_ID);
    a.setAttribute('role', 'button');
    a.setAttribute('aria-label', 'Informazioni sul servizio');
    a.innerHTML = icon('it-info-circle');

    titleEl.appendChild(a);
    document.body.appendChild(buildInfoModal(items));
  };

  // popola #last_update su QUALUNQUE pagina servizio che dichiari "lastUpdate"
  // in services.json (incluse quelle con un widget dedicato come
  // MaintenanceWorks, che non tocca piu' questo elemento). Silenzioso su
  // qualunque fallimento: non deve mai bloccare o rompere il resto della testata.
  P.renderLastUpdate = function (rec) {
    var el = $('last_update');
    if (!el) return Promise.resolve();

    var cfg = rec && rec.lastUpdate;
    if (!cfg || !cfg.alias) { el.textContent = ''; return Promise.resolve(); }

    return OpenData.getData(cfg.alias, { silent: true })
      .then(function (raw) {
        var iso = computeLastUpdateIso(raw, cfg);
        el.textContent = iso ? 'Ultimo aggiornamento ' + fmtDate(iso) : '';
      })
      .catch(function () {
        el.textContent = '';
      });
  };

  // popola <span id="categoryOBJ"> con la "categoria" dell'oggetto scheda,
  // secondo rec.category = { alias, field } (solo rec.type === 'sheet').
  // Silenzioso su qualunque fallimento: non deve mai bloccare il resto
  // della testata. Stesso pattern di P.resolveTitle / P.renderLastUpdate:
  // il dataset referenziato ha gia' applicato il filtro obj_id da query
  // string (se dichiarato tra i suoi "filters"), quindi qui arriva gia'
  // il solo record dell'oggetto corrente.
  P.renderCategory = function (rec) {
    var el = $('categoryOBJ');
    if (!el) return Promise.resolve();

    var cfg = (rec && rec.type === 'sheet') ? rec.category : null;
    if (!cfg || !cfg.alias || !cfg.field) { el.textContent = ''; return Promise.resolve(); }

    return OpenData.getData(cfg.alias, { silent: true })
      .then(function (raw) {
        var record = Array.isArray(raw) ? raw[0] : raw;
        var value = record ? record[cfg.field] : null;
        el.textContent = (value != null && value !== '') ? value : '';
      })
      .catch(function () {
        el.textContent = '';
      });
  };

  // Rende disponibili i dataset "is_infoGroup" (gia' filtrati e ordinati) ad
  // uno script esterno che renderizza le schede informative. Doppio canale
  // perche' l'init di ServiceHead e' asincrono:
  //  - window.serviceHeadInfoGroups: comodo se l'altro script parte DOPO
  //    che questi dati sono gia' pronti (puo' leggerlo subito, senza eventi).
  //  - evento "serviceHead:infoGroupsReady": necessario se l'altro script
  //    parte PRIMA (si mette in ascolto e riceve i dati non appena pronti).
  // Ogni voce dell'array e' la definizione del dataset da services.json
  // (con alias, nameDataset, infoGroupPosition, ecc.): il fetch effettivo
  // resta a carico dello script consumer, tramite OpenData.getData(alias).
  P.exposeInfoGroups = function (rec) {
    var infoGroups = resolveInfoGroupDatasets(rec);
    window.serviceHeadInfoGroups = infoGroups;

    document.dispatchEvent(new CustomEvent('serviceHead:infoGroupsReady', {
      detail: { service: this.service, type: rec && rec.type, infoGroups: infoGroups }
    }));

    return infoGroups;
  };

  P.init = function () {
    this.showSkeleton();
    var self = this;
    OpenData.loadService(this.service, this.url || undefined)
      .then(function (rec) {
        return self.resolveTitle(rec).then(function (title) {
          self.render(rec, title);
          self.exposeInfoGroups(rec);
          var lastUpdatePromise = self.renderLastUpdate(rec);
          var categoryPromise = self.renderCategory(rec);

          // Prova di disponibilita' all'avvio: le pagine renderizzano da questi
          // fetch, quindi se l'opendata e' giu' lo segnaliamo subito. In testata
          // basta una prova "leggera" sul primo dataset.
          var keys = OpenData.aliases();
          var probePromise = keys.length ? OpenData.probe({ aliases: keys.slice(0, 1) }) : null;

          // lo spinner globale resta visibile finche' anche l'ultima di queste
          // promesse non e' terminata
          return Promise.all([probePromise, lastUpdatePromise, categoryPromise]);
        });
      })
      .catch(function (err) {
        console.error('[service-head]', err);
        self.render(null, '');
        var el = $('last_update');
        if (el) el.textContent = '';
        var catEl = $('categoryOBJ');
        if (catEl) catEl.textContent = '';
      })
      .finally(function () {
        hidePageLoader();
      });
  };

  // Toglie "obj_id" dall'URL corrente e ricarica: index.php gestisce gia'
  // questo esatto scenario ("sheet valido senza obj_id", Caso 2 nel router)
  // rimandando a bad_request. Non duplichiamo qui quella logica: la
  // riattiviamo semplicemente togliendo il parametro che non ha trovato
  // corrispondenza in nessun record.
  function redirectToBadRequest() {
    try {
      var url = new URL(window.location.href);
      url.searchParams.delete('obj_id');
      window.location.replace(url.toString());
    } catch (e) {
      console.error('[service-head] impossibile ricostruire l\'URL per il redirect a bad_request', e);
    }
  }

  // Calcola il titolo effettivo da mostrare:
  //  - "service": sempre il titolo statico (rec.title), nessun fetch aggiuntivo.
  //  - "sheet": rec.title + " #" + valore di rec.titleField letto dal record
  //    di rec.titleDataset (che tipicamente ha gia' un filtro "obj_id" da
  //    query string dichiarato tra i suoi "filters": OpenData.getData lo
  //    applica automaticamente). Se manca la config, il dataset non risponde,
  //    o il campo non c'e' nel record  fallback silenzioso al titolo statico.
  //
  //  ECCEZIONE: se il fetch riesce ma restituisce un ARRAY VUOTO (dataset
  //  filtrato per "obj_id" senza nessuna corrispondenza), non e' un errore
  //  di rete: e' un obj_id che non esiste (piu') nel dataset. In questo
  //  caso NON si fa fallback silenzioso al titolo statico (la pagina
  //  mostrerebbe contenuti vuoti/fuorvianti per un oggetto inesistente):
  //  si rimanda a bad_request, coerentemente con index.php.
  P.resolveTitle = function (rec) {
    var staticTitle = (rec && rec.title) || '';

    if (!rec || rec.type !== 'sheet' || !rec.titleDataset || !rec.titleField) {
      return Promise.resolve(staticTitle);
    }

    return OpenData.getData(rec.titleDataset, { silent: true })
      .then(function (raw) {
        if (Array.isArray(raw) && raw.length === 0) {
          redirectToBadRequest();
          return staticTitle; // placeholder: la pagina sta per essere sostituita dal redirect
        }

        var record = Array.isArray(raw) ? raw[0] : raw;
        var value = record ? record[rec.titleField] : null;
        return (value != null && value !== '') ? (staticTitle + ' #' + value) : staticTitle;
      })
      .catch(function () {
        // fallimento di RETE (non "record assente"): qui il fallback
        // silenzioso resta corretto, non e' detto che l'obj_id sia invalido.
        return staticTitle;
      });
  };

  // skeleton su titolo (+ eventuali echo), sottotitolo, ultimo aggiornamento
  // e lista dataset
  P.showSkeleton = function () {
    var t = $('title-head-service'), s = $('subtitle-head-service'), ds = $('list-dataset-used'), lu = $('last_update'), cat = $('categoryOBJ');
    var skeletonBar = bar('60%', '1.8rem');
    if (t) t.innerHTML = skeletonBar;
    var echoes = document.querySelectorAll('.js-title-echo');
    for (var i = 0; i < echoes.length; i++) echoes[i].innerHTML = skeletonBar;
    if (s) s.innerHTML = bar('80%', '1rem');
    if (lu) lu.innerHTML = bar('180px', '1rem');
    if (cat) cat.innerHTML = bar('100px', '1rem');
    if (ds) {
      var li = '<li class="mb-2">' + bar('70%', '1rem') + '</li>';
      ds.innerHTML = li + li + li;
    }
    toggleDatasetTrigger(false); // nascondo il bottone finche' non so se ci sono datasets
  };

  function bar(w, h) {
    return '<span class="skeleton" style="display:inline-block;width:' + w + ';height:' + h + ';border-radius:4px;"></span>';
  }

  // Scrive il titolo in TUTTI i punti della pagina che lo mostrano: l'elemento
  // primario #title-head-service (unico, riceve anche l'icona informazioni)
  // + qualunque "eco" dello stesso titolo altrove in pagina (es. dentro un
  // hero banner), marcato con la classe "js-title-echo" invece di un secondo
  // id duplicato (gli id devono essere unici in una pagina HTML valida).
  function writeTitleEverywhere(text) {
    var primary = $('title-head-service');
    if (primary) primary.textContent = text;

    var echoes = document.querySelectorAll('.js-title-echo');
    for (var i = 0; i < echoes.length; i++) echoes[i].textContent = text;

    return primary;
  }

  P.render = function (rec, title) {
    var s = $('subtitle-head-service'), ds = $('list-dataset-used');
    var effectiveTitle = title != null ? title : ((rec && rec.title) || '');

    var t = writeTitleEverywhere(effectiveTitle);
    if (t) this.renderInfo(rec, t);

    if (s) s.textContent = (rec && rec.desc) || '';

    this.renderAlert(rec);

    var datasets = (rec && rec.datasets) || [];
    if (!datasets.length) {
      if (ds) ds.innerHTML = '';
      removeDatasetUI();
      return;
    }

    if (ds) {
      ds.innerHTML = datasets.map(function (d) {
        return ''
          + '<li class="mb-2">'
          + '  <a href="' + (d.url || '#') + '" class="span-list-costum" target="_blank" rel="noopener">' + esc(d.nameDataset)
          + '    <svg class="icon icon-primary icon-sm"><use href="' + sprite('it-external-link') + '"></use></svg>'
          + '  </a>'
          + '</li>';
      }).join('');
    }
    toggleDatasetTrigger(true);
  };

  P.renderAlert = function (rec) {
    var a = (rec && rec.alert && rec.alert[0]) || null;
    if (!a || !a.text) { hideServiceAlert(); return; }
    showServiceAlert(a.typeAlert || 'info', a.text);
  };
})();
