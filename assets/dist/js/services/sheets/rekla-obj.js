/**
 * =============================================================================
 * segnalazioni-obj.js
 * =============================================================================
 * Popola il contenitore <div id="segnOBJid"> con le segnalazioni (record del
 * dataset) che corrispondono all'obj_id corrente della pagina.
 *
 * A differenza di service-head.js, qui NON si passa da services.json /
 * OpenData: il fetch e' diretto verso l'URL in data-url, che arriva da
 * config.php ("url_segnalazioni_dataset"). Se il portale non abilita CORS,
 * indicare li' l'URL del relay (api/opendata_relay.php?u=...).
 *
 * Dataset atteso: elenco delle segnalazioni dei cittadini, con i campi
 * id / tema / stato / valore_localizzazione.
 *
 * HTML atteso in pagina (gia' presente, non serve modificarlo):
 *
 *   <div class="accordion-body" id="segnOBJid"
 *        data-url="<?= htmlspecialchars(URL_SEGNALAZIONI_DATASET) ?>"
 *        data-value="<?= htmlspecialchars(strtoupper($obj_id)) ?>">
 *   </div>
 *
 * Il valore di data-value e' l'obj_id (gia' in maiuscolo lato PHP) da
 * confrontare col campo "valore_localizzazione" di ciascun record scaricato.
 *
 * IMPORTANTE: i nomi dei campi ID_FIELD / TEMA_FIELD / STATO_FIELD qui sotto
 * sono segnaposto ("id", "tema", "stato"): vanno allineati ai nomi REALI
 * delle colonne presenti nel JSON scaricato (aprendo il file o ispezionando
 * un record in console si vede subito come si chiamano davvero).
 * =============================================================================
 */
(function () {
  'use strict';

  // -----------------------------------------------------------------------
  // CONFIG — unico punto da toccare se cambiano i nomi dei campi
  // (l'URL del dataset arriva da config.php: url_segnalazioni_dataset)
  // -----------------------------------------------------------------------

  var CONTAINER_ID = 'segnOBJid';

  var MATCH_FIELD = 'valore_localizzazione'; // campo su cui filtrare per obj_id
  var ID_FIELD    = 'id';                    // -> colonna "#"
  var TEMA_FIELD  = 'tema';                  // -> colonna "Tema"
  var STATO_FIELD = 'stato';                 // -> colonna "Stato"

  var EMPTY_TEXT = 'Nessuna segnalazione presente';

  // -----------------------------------------------------------------------
  // HELPERS
  // -----------------------------------------------------------------------
  function $(id) { return document.getElementById(id); }

  // escape HTML di base per evitare injection quando inseriamo testo nel DOM
  function esc(s) {
    var d = document.createElement('div');
    d.textContent = s == null ? '' : s;
    return d.innerHTML;
  }

  function norm(v) {
    return v == null ? '' : String(v).trim().toUpperCase();
  }

  // -----------------------------------------------------------------------
  // RENDER
  // -----------------------------------------------------------------------
  function buildTable(records) {
    var rows = records.map(function (r) {
      return ''
        + '<tr>'
        + '  <th scope="row">' + esc(r[ID_FIELD]) + '</th>'
        + '  <td>' + esc(r[TEMA_FIELD]) + '</td>'
        + '  <td>' + esc(r[STATO_FIELD]) + '</td>'
        + '</tr>';
    }).join('');

    return ''
      + '<table class="table">'
      + '  <thead>'
      + '    <tr>'
      + '      <th scope="col">#</th>'
      + '      <th scope="col">Tema</th>'
      + '      <th scope="col">Stato</th>'
      + '    </tr>'
      + '  </thead>'
      + '  <tbody>'
      +      rows
      + '  </tbody>'
      + '</table>';
  }

  function render(container, records) {
    if (!records || !records.length) {
      container.textContent = EMPTY_TEXT;
      return;
    }
    container.innerHTML = buildTable(records);
  }

  // -----------------------------------------------------------------------
  // FETCH + FILTRO
  // -----------------------------------------------------------------------
  // Il JSON scaricato puo' arrivare come array puro, oppure incapsulato
  // (es. { result: [...] }, tipico di alcuni export CKAN): questa funzione
  // prova le forme piu' comuni prima di arrendersi.
  function extractList(data) {
    if (Array.isArray(data)) return data;
    if (data && Array.isArray(data.result)) return data.result;
    if (data && Array.isArray(data.records)) return data.records;
    if (data && data.result && Array.isArray(data.result.records)) return data.result.records;
    return [];
  }

  function init() {
    var container = $(CONTAINER_ID);
    if (!container) return;

    var objId = norm(container.dataset.value);
    var datasetUrl = container.dataset.url;

    // nessun dataset configurato: niente fetch
    if (!datasetUrl) {
      container.textContent = EMPTY_TEXT;
      return;
    }

    container.textContent = 'Caricamento in corso...';

    fetch(datasetUrl)
      .then(function (response) {
        if (!response.ok) throw new Error('HTTP ' + response.status);
        return response.json();
      })
      .then(function (data) {
        var list = extractList(data);

        var filtered = list.filter(function (record) {
          return record && norm(record[MATCH_FIELD]) === objId;
        });

        render(container, filtered);
      })
      .catch(function (err) {
        console.error('[segnalazioni-obj]', err);
        // fallimento silenzioso verso l'utente: non deve mostrare errori tecnici,
        // solo il messaggio "nessuna segnalazione"
        container.textContent = EMPTY_TEXT;
      });
  }

  document.addEventListener('DOMContentLoaded', init);
})();
