# Comune in chiaro

> Piattaforma per la valorizzazione dei dati aperti comunali.
> Consente di creare interfacce semplici e accessibili per consultare e visualizzare gli Open Data.
> 
[![License: AGPL v3](https://img.shields.io/badge/License-AGPL_v3-blue.svg)](LICENCE)

## Struttura del repository

```
api/               relay PHP verso CKAN (opendata_relay.php)
assets/data/       services.json e altri dati statici
assets/dist/       bundle JS/CSS compilato (service-renderer.js, ecc.)
config/            config.php (base_url, CSP, ente, ecc.)
data/              statistiche di accesso generate dal server (non versionate)
views/             partial PHP (header, footer, error page, testate servizio e scheda)
```

> Il repository contiene la piattaforma con **valori di esempio**: le pagine dei
> singoli servizi, i dataset e i riferimenti reali dell'ente non sono inclusi.
> Le pagine vanno aggiunte in `views/services/services/` e `views/services/sheets/`,
> con il nome uguale all'`id` del servizio (es. `test.php`): finché la pagina non
> esiste, il servizio risponde 404. Un eventuale script dedicato va in
> `assets/dist/js/services/services/services-<id>.js` (per le schede
> `assets/dist/js/services/sheets/sheets-<id>.js`) e viene caricato da solo.

## Prerequisiti

`PHP >= 8.1` con estensione cURL (usata dal relay)

`CKAN >= 2.10`

## Configurazione

`config/config.php` (da copiare/valorizzare per la propria installazione):

```php
return [
    // obbligatori: se ne manca uno il servizio risponde 500
    'base_url'              => '/comune-in-chiaro/',
    'name_service'          => 'NOME SERVIZIO',
    'name_service_sh'       => 'NOME SERVIZIO (breve)',
    'desc_service'          => 'Descrizione del servizio',
    'version_service'       => '1.2.0 (beta)',
    'ente'                  => 'Nome Ente',
    'embed_parent_origin'   => 'https://www.esempio-ente.it/', // per frame-ancestors
    'csp_img_src_extra'     => 'https://www.esempio-ente.it/',

    // facoltativi
    'csp_connect_src_extra' => 'https://dati.esempio-ente.it', // host chiamati direttamente dal browser
    'site'                  => '',  // URL pubblico assoluto; vuoto = base_url
    'site_pa'               => 'https://www.esempio-ente.it/',
];
```

Sono facoltativi anche i contatti e i link dell'ente (`indirizzo`, `cf_piva`, `pec`,
`ufficio`, `ufficio_url`, `url_privacy`, `url_accessibilita`,
`url_accessibilita_segnala`, `url_segnalazioni`, `url_opendata`,
`url_segnalazioni_dataset`): se un valore è vuoto, l'elemento non viene mostrato
(per `url_opendata` il link porta a dati.gov.it).

Se `site` è valorizzato, il servizio va aperto da quello stesso host: la CSP
ammette solo risorse della stessa origine.

Se un dataset viene chiamato **direttamente** (senza relay) e supporta CORS,
il suo host va comunque aggiunto a `csp_connect_src_extra`, altrimenti la CSP
blocca la richiesta anche se il CORS la permetterebbe.

## `services.json`

Array di **servizi**. Campi principali di ogni servizio:

| Campo | Note | Obbligatorio |
|---|---|---|
| `id` | slug, `a-z 0-9 _ -` | ✅ |
| `title`| mostrato in testata; per `type: "sheet"` può arrivare dai dati (`titleDataset`, vedi sotto) | ✅ |
| `type` | `service` oppure `sheet` (scheda di un singolo oggetto, non mostrata in home) | ✅ |
| `desc` | sottotitolo, testo semplice | |
| `alert` | array `{typeAlert, text}` — **solo `alert[0]` viene mostrato** | |
| `descriptiion` | *(sic, refuso storico mantenuto nel codice)* array di blocchi `{tag: testo}` per il modale info. Tag ammessi: `p, b, i, strong, em, h3, h4, span, ul, li, br` | |
| `link` | indirizzo aperto dalla card in home, es. `?service=test&map=true&breadCrumb=true` | per i `service` |
| `tags` | array di parole chiave mostrate nella card | |
| `new` | `true` = etichetta "New" nella card | |
| `allowEmbed` | `true` = il servizio si può incorporare in un iframe (`?embed=true`) dal sito indicato in `embed_parent_origin` | |
| `datasets` | vedi sotto | |

Parametri utilizzabili in `link`: `map=true` carica Leaflet e Turf, `breadCrumb=true`
mostra il percorso di navigazione, `scan=true` carica il lettore di QR code.

Esempio minimo (quello completo è in `assets/data/services.json`):

```json
{
  "id": "test",
  "type": "service",
  "title": "Test",
  "desc": "Ecco un test.",
  "alert": [{ "typeAlert": "warning", "text": "Messaggio di warning." }],
  "descriptiion": [{ "p": "Inizio della descrizione." }],
  "datasets": [
    {
      "nameDataset": "Dataset1",
      "alias": "test1",
      "url": "https://dati.esempio-ente.it/test1",
      "cache": true,
      "fetch": "https://dati.esempio-ente.it/test1"
    }
  ]
}
```

### Dataset — campi

| Campo | Obbligatorio | Note |
|---|---|---|
| `alias` | ✅ | univoco nel Registry di **pagina** (non solo nel servizio) |
| `fetch` | ✅ | stringa o array di URL alternativi (vedi sotto) |
| `nameDataset` / `url` | consigliato | etichetta + link mostrati in testata (`url` non è l'endpoint dati) |
| `cache` | | default globale `true`; cache = Promise in memoria, per alias, valida per la sessione di pagina |
| `recordsPath`, `groupKeyField`, `groupCountField` | | per JSON raggruppati non standard, es. `"giorni.*.interventi"` |
| `filters` | | array condizioni in AND, operatori: `= != > >= < <= contains startsWith endsWith in notIn isNull isNotNull` |

`fetch` come array — tentativo in ordine, il primo che risponde vince:

```json
"fetch": [
  "https://dati.esempio-ente.it/dataset/.../download/file.json",
  "api/opendata_relay.php?u=https%3A%2F%2Fdati.esempio-ente.it%2Fdataset%2F...%2Fdownload%2Ffile.json"
]
```

Ogni endpoint viene ritentato (default 3 volte, backoff esponenziale), tranne
quando l'errore assomiglia a un blocco CORS/CSP: in quel caso si passa
**subito** all'endpoint successivo, senza retry. **Non c'è riscrittura
automatica dell'URL**: se serve il relay va scritto esplicitamente in `fetch`.

## Schede (`type: "sheet"`)

Si aprono con `?sheet=<id>&obj_id=<codice>` e mostrano i dati di un solo oggetto.

| Campo del servizio | Note |
|---|---|
| `titleDataset`, `titleField` | alias e campo da cui leggere il titolo |
| `category` | `{alias, field}`: categoria mostrata sopra il titolo |
| `lastUpdate` | `{alias, field}` oppure `{alias, recordsPath, dateField}`: "Ultimo aggiornamento" (vale anche per `service`) |

| Campo del dataset | Note |
|---|---|
| `is_infoGroup` | `true` = mostrato come riquadro nella scheda |
| `infoGroupPosition` | ordine dei riquadri |
| `fields` | facoltativo, `[{field, label}]`: colonne da mostrare |

**Ogni dataset della scheda, GeoJSON compresi, deve avere il filtro su `obj_id`**:
senza filtro il riquadro mostra il primo record del dataset, non quello richiesto.

```json
"filters": [{ "field": "id", "operator": "=", "source": "query", "parameter": "obj_id" }]
```

Nei GeoJSON il campo va indicato con il prefisso `properties.` (es. `"properties.id"`).

L'immagine di testata è `assets/dist/img/sheet/hero/<id>.(jpg|png|svg|webp|gif)`;
se manca si usa `default.svg`.

## Usare `OpenData` in una pagina

```javascript
await OpenData.loadService('test');               // legge services.json, registra i dataset
const dati = await OpenData.getData('test1');     // filtri già applicati; sort/limit no

console.log(dati);
```

`getData` restituisce i dati **nella stessa forma del file sorgente**: un array
resta un array, un GeoJSON resta una `FeatureCollection`, un JSON raggruppato
(`recordsPath`) resta raggruppato.

Altri metodi utili:

```javascript
await OpenData.refresh('test1');          // ignora la cache
OpenData.getInfo('test1');                // { recordCount, source, timestamp }
OpenData.onError((err, ctx) => { ... });  // logica aggiuntiva oltre all'alert automatico
```

Se il div `#service-head` in pagina espone `data-url`, quell'URL viene usato
per `services.json`. In assenza di configurazione, `OpenData` usa un
fallback (`assets/data/services.json`) e stampa un warning in console —
in produzione conviene impostare sempre `data-url` esplicitamente.

Filtri con `"source": "query"` (es. su `?obj_id=15`) si applicano da soli
aprendo la pagina con quel parametro in URL: nessuna logica di filtraggio da
scrivere lato pagina. Per le pagine di dettaglio
vedi "Schede" qui sopra.

Più servizi nella stessa pagina condividono lo stesso Registry: alias uguali
tra servizi diversi si sovrascrivono a vicenda — usa alias namespaced
(`"servizio:alias"`) per evitare collisioni.

## Il relay `opendata_relay.php`

Relay same-origin verso host CKAN allowlistati, per i dataset che non
restituiscono `Access-Control-Allow-Origin`.

- Solo `GET` (altrimenti `405`).
- Allowlist anti-SSRF: solo gli host in `ALLOWED_HOSTS` sono inoltrabili (nel
  repo la lista è vuota: va compilata con il proprio portale); host diverso → `403`.
  Anche ogni redirect viene ricontrollato.
- Risposta massima 100 MB (`MAX_RESPONSE_BYTES`); i `Content-Type` non previsti
  vengono restituiti come `application/octet-stream`.
- Parametro `u`: URL reale urlencodato. Va costruito a mano, non c'è un tool
  in questo repo che lo generi.
- Nessuna cache lato server (ogni richiesta è live); la cache in memoria
  browser resta gestita da `OpenData` tramite il campo `cache` del dataset.
- Timeout: 8s connessione, 15s totali, max 5 redirect.
- Errori in JSON: `{ "error", "status", "detail" }`.

Il percorso da usare in `fetch` è `api/opendata_relay.php?u=...`.

## Statistiche di accesso

`index.php` registra ogni richiesta in `data/stats.jsonl` (data, pagina, esito,
codice HTTP; nessun dato personale). La cartella deve essere scrivibile dal
server web e non raggiungibile via HTTP: su Apache ci pensa `data/.htaccess`,
su altri server va bloccata nella configurazione.

## API di `OpenData`

| Metodo | Descrizione |
|---|---|
| `configure(opts)` | `servicesUrl, retries(3), retryDelay(700ms), backoff(2), timeout(12000ms), cache(true), errorText` |
| `onError(fn)` | handler aggiuntivo `(err, context)` |
| `register(list)` / `get(alias)` / `aliases()` | gestione diretta del Registry |
| `loadServices(url?)` | scarica `services.json` intero |
| `loadService(id, url?)` | trova il servizio (per `id` o per `?service=` / `?sheet=` nel `link`) e ne registra i dataset |
| `getData(alias, opts?)` | dati filtrati (Promise); `opts: {config, init, silent}` |
| `refresh(alias, opts?)` | come sopra ma invalida prima la cache |
| `getInfo(alias)` | statistiche ultimo fetch riuscito, o `null` |
| `probe(opts?)` | verifica raggiungibilità; `opts: {aliases, config, init, requireAll(true)}` |
| `showAlert(type, text)` / `hideAlert()` | alert generico riusabile |

## Elementi DOM usati da `ServiceHead`

| Id / selettore | Ruolo |
|---|---|
| `#spinnerLoadService` | spinner globale di caricamento pagina |
| `#title-head-service` / `#subtitle-head-service` | titolo / sottotitolo |
| `#alertMessageService` | alert editoriale (`alert[0]`) **e** errori di rete |
| `#list-dataset-used` | elenco dataset in testata |
| `[data-bs-target="#modalDataset"]` | bottone apertura modale dataset (nascosto se nessun dataset) |
| `#infoServiceModal` | modale con `descriptiion` |
| `#last_update` | data di "Ultimo aggiornamento" (`lastUpdate`) |
| `#categoryOBJ` | categoria dell'oggetto, solo schede (`category`) |
