/**
 * =============================================================================
 * info-group.js
 * =============================================================================
 * Consuma i dataset "is_infoGroup" pubblicati da service-head.js (solo pagine
 * "sheet") e renderizza, dentro <div id="infoGroup">, una carousel Splide con
 * una scheda ("it-card") per dataset, ordinata secondo "infoGroupPosition".
 *
 * Doppio canale di consumo, perche' service-head.js e' asincrono e questo
 * script puo' partire prima o dopo che i dati siano pronti:
 *   - window.serviceHeadInfoGroups: gia' presente se arrivo dopo.
 *   - evento "serviceHead:infoGroupsReady": lo ascolto se arrivo prima.
 *
 * Per ciascun dataset (via OpenData.getData(alias, {silent:true})) risolvo
 * UN record da mostrare in tabella:
 *   - GeoJSON (FeatureCollection)          -> properties della 1a feature
 *   - array (tipico: dataset filtrato obj_id)  -> il 1o elemento dell'array
 *   - oggetto semplice                         -> l'oggetto stesso
 *
 * Le colonne mostrate sono, di default, TUTTE le proprieta' del record (esclusi
 * pochi campi tecnici, vedi HIDDEN_FIELDS). Se in services.json il dataset
 * dichiara facoltativamente:
 *
 *   "fields": [
 *     { "field": "altezza", "label": "Altezza (m)" },
 *     { "field": "diametro_chioma", "label": "Diametro chioma (m)" }
 *   ]
 *
 * allora vengono mostrate SOLO quelle proprieta', nell'ordine indicato e con
 * l'etichetta specificata (fallback al nome del campo se "label" manca).
 * Questo evita di dover toccare il JS per decidere quali colonne mostrare.
 *
 * Un fallimento sul singolo dataset (rete, alias assente, ecc.) non blocca gli
 * altri: quella scheda mostra semplicemente "Dato non disponibile".
 * =============================================================================
 */
(function () {
  'use strict';

  var CONTAINER_ID = 'infoGroup';

  function $(id) { return document.getElementById(id); }

  function esc(s) {
    var d = document.createElement('div');
    d.textContent = s == null ? '' : s;
    return d.innerHTML;
  }

  // formattazione minima del valore per la cella: booleani e array leggibili,
  // resto lasciato cosi' com'e' (esc() pensa comunque all'escaping HTML)
  function fmtValue(v) {
    if (v == null || v === '') return 'ND';
    if (typeof v === 'boolean') return v ? 'Sì' : 'No';
    if (Array.isArray(v)) return v.length ? v.join(', ') : 'ND';
    return v;
    }

  // campi tecnici che non ha senso mostrare in scheda anche in assenza di una
  // whitelist "fields" esplicita (chiavi di raggruppamento, geometrie, ecc.)
  var HIDDEN_FIELDS = { geometry: 1, type: 1 , id: 1};

  // estrae il singolo record "significativo" dal dato grezzo restituito da
  // OpenData.getData, qualunque sia la forma (GeoJSON / array / oggetto)
  function extractRecord(raw) {
    if (!raw) return null;

    if (raw.type === 'FeatureCollection' && Array.isArray(raw.features)) {
      var feature = raw.features[0];
      return (feature && feature.properties) ? feature.properties : null;
    }
    if (Array.isArray(raw)) return raw.length ? raw[0] : null;
    if (typeof raw === 'object') return raw;
    return null;
  }

  // righe della tabella: whitelist "fields" del dataset se presente,
  // altrimenti tutte le proprieta' del record (tranne HIDDEN_FIELDS)
  function buildRows(record, ds) {
    if (!record) {
        return '<tr><td colspan="2">Dato non disponibile</td></tr>';
    }

    var entries;

    if (Array.isArray(ds.fields) && ds.fields.length) {
        entries = ds.fields.map(function (f) {
        return {
            label: formatLabel(f.label || f.field),
            value: record[f.field]
        };
        });
    } else {
        entries = Object.keys(record)
        .filter(function (k) {
            return !HIDDEN_FIELDS[k] && k !== 'id';
        })
        .map(function (k) {
            return {
            label: formatLabel(k),
            value: record[k]
            };
        });
    }

    if (!entries.length) {
        return '<tr><td colspan="2">Dato non disponibile</td></tr>';
    }

    return entries.map(function (e) {
        return '<tr><th scope="row">' 
        + esc(e.label) 
        + '</th><td>' 
        + esc(fmtValue(e.value)) 
        + '</td></tr>';
    }).join('');
    }

  function formatLabel(label) {
    return String(label)
        .replace(/[_-]+/g, ' ')
        .toUpperCase();
    }

  function buildSlide(ds, record) {
    return ''
      + '<li class="splide__slide lined_slide">'
      + '  <div class="it-single-slide-wrapper h-100 h-100-costum p-2">'
      + '    <article class="it-card it-card-height-full rounded shadow-sm border px-4 py-3">'
      + '      <h3 class="it-card-title">' + esc(ds.nameDataset || ds.alias) + '</h3>'
      + '      <div class="it-card-body">'
      + '        <table class="table">'
      + '          <tbody>' + buildRows(record, ds) + '</tbody>'
      + '        </table>'
      + '      </div>'
      + '    </article>'
      + '  </div>'
      + '</li>';
  }

  function buildCarouselShell(innerListHtml) {
    return ''
      + '<div class="row">'
      + '  <div class="col-12">'
      + '    <div class="it-carousel-wrapper splide it-carousel-landscape-abstract-three-cols-arrow-visible" data-bs-carousel-splide data-splide=\'{"height":"auto"}\'>'
      + '      <div class="splide__track">'
      + '        <ul class="splide__list ul-carousel-costum">' + innerListHtml + '</ul>'
      + '      </div>'
      + '    </div>'
      + '  </div>'
      + '</div>';
  }

  // Il markup viene iniettato in modo asincrono, saltando l'inizializzazione
  // automatica di Bootstrap Italia eseguita al DOMContentLoaded.
  // Utilizziamo l'API ufficiale window.bootstrap.Carousel fornita da Bootstrap Italia.
  function mountSplide(container) {
    if (!window.bootstrap || typeof window.bootstrap.Carousel === 'undefined') return;

    var el = container.querySelector('[data-bs-carousel-splide]');
    if (!el) return;

    // Se esiste già un'istanza Bootstrap associata a questo elemento, la distruggiamo
    var existingInstance = window.bootstrap.Carousel.getInstance(el);
    if (existingInstance && typeof existingInstance.destroy === 'function') {
      existingInstance.destroy();
    }

    // Inizializziamo la nuova istanza Carousel di Bootstrap Italia
    new window.bootstrap.Carousel(el);
  }

  function render(container, infoGroups, records) {
    console.log('Render di', records.length, 'schede');

    var slides = infoGroups.map(function (ds, i) {
      return buildSlide(ds, records[i]);
    }).join('');

    container.innerHTML = buildCarouselShell(slides);

    mountSplide(container);

    // Notifica generica per eventuali script esterni
    document.dispatchEvent(new CustomEvent('infoGroup:rendered', { detail: { count: infoGroups.length } }));
  }

  function loadAndRender(infoGroups) {

    var container = $(CONTAINER_ID);
    if (!container) return;

    if (!infoGroups || !infoGroups.length) {
        container.innerHTML = '';
        return;
    }

    console.log('Dataset da caricare:', infoGroups.map(function(ds) {
        return ds.alias;
    }));

    var jobs = infoGroups.map(function (ds) {

        return window.OpenData.getData(ds.alias, { silent: true })

            .then(function(raw) {

                console.log(
                    'Dataset ricevuto:',
                    ds.alias,
                    raw && raw.type ? raw.type : typeof raw
                );

                return extractRecord(raw);

            })

            .catch(function(err) {

                console.error('Errore dataset', ds.alias, err);

                return null;
            });

    });

    Promise.all(jobs).then(function(records) {

        render(container, infoGroups, records);

    });

}

  function start() {
        if (window.serviceHeadInfoGroups) {
            loadAndRender(window.serviceHeadInfoGroups);
            return;
        }

        document.addEventListener(
            'serviceHead:infoGroupsReady',
            function (e) {
                loadAndRender(e.detail && e.detail.infoGroups);
            },
            { once: true }
        );
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, { once: true });
    } else {
        start();
    }
})();
