# Comune in Chiaro

[![License: AGPL v3](https://img.shields.io/badge/License-AGPL_v3-blue.svg)](LICENCE)
[![Bootstrap Italia](https://img.shields.io/badge/Bootstrap_Italia-2.18.3-blue)](https://italia.github.io/bootstrap-italia/)

Servizi per consultare i dati aperti di un ente: calendari con filtri e mappe,
schede di singoli oggetti. Un servizio si aggiunge descrivendolo in un file JSON,
senza scrivere pagine o script.

> Il repository contiene **valori di esempio**: dataset, contatti e link dell'ente
> vanno compilati nella configurazione.

## Requisiti

- PHP 8.1 o superiore, con le estensioni cURL e iconv
- una cartella in cui PHP possa scrivere, per la copia dei dati e le statistiche
- Apache con `.htaccess` attivi. Su altri server bisogna vietare a mano l'accesso
  dal web alla cartella `app/` e a quella dei dati

Non servono database, Node o operazioni pianificate.

## Installazione

1. Scaricare lo zip `comune-in-chiaro-<versione>.zip` dalla pagina
   [Releases](../../releases), non "Source code": solo il primo contiene le librerie PHP.
2. In `app/config/` copiare i due file di esempio e compilarli:
   - `config.example.php` → `config.php`
   - `services.example.json` → `services.json`
3. Caricare la cartella sul server.
4. Dare a PHP il permesso di scrivere in `app/cache` e `app/statistiche`, oppure
   indicare altre cartelle in `config.php`, per esempio in `data/`. Se sono fuori da
   `app/`, copiarci dentro il file `app/.htaccess`: senza, dati e statistiche
   sarebbero leggibili dal web.
5. Verificare che `app/config/services.json` aperto dal browser dia **errore 403**.

Per provarlo sul proprio PC: `php -S localhost:8000` (ignora `.htaccess`, quindi
non va usato in produzione).

### Dal codice sorgente

```
composer install --working-dir=app --no-dev
```

## Aggiornamento

Le release non contengono la configurazione né i dati: basta **sovrascrivere i file,
senza eliminare niente**.

1. Leggere le note della release. Se non è compatibile con la versione installata è
   scritto lì, con i passaggi da seguire al posto di questi.
2. Scaricare sul proprio PC una copia di tutta la cartella del servizio.
3. Scaricare `comune-in-chiaro-<versione>.zip` dalla pagina [Releases](../../releases)
   ed estrarlo sul PC.
4. Caricare sul server **il contenuto** della cartella `comune-in-chiaro` estratta,
   sovrascrivendo i file. Non eliminare prima quelli presenti e non usare la
   sincronizzazione che cancella i file in più.
5. In `app/config/config.php` aggiornare `version_service` e aggiungere le eventuali
   voci nuove indicate nelle note, copiandole da `config.example.php`.
6. Aprire home, un servizio e una scheda. Se la grafica è strana, Ctrl+F5.

Per tornare indietro si ricarica la copia del punto 2, tranne le cartelle dei dati.

| Da non eliminare | Contiene |
|---|---|
| `app/config/config.php`, `app/config/services.json` | configurazione dell'ente |
| cartelle `cache` e `statistiche` indicate in `config.php` | dati scaricati e visite. La cache si ricrea da sola, le statistiche no |
| `.htaccess` in `app/` e nella cartella dei dati | impediscono di leggere quei file dal web |
| immagini aggiunte in `assets/dist/img/` | testate delle schede |

Logo, favicon, template, CSS e `.htaccess` principale modificati a mano vengono
invece sovrascritti: vanno rimessi dalla copia.

## Com'è fatto

| File | Cosa fa |
|---|---|
| `index.php` | controlla la richiesta e sceglie il template |
| `.htaccess` | requisiti AGID: niente elenco delle cartelle, niente TRACE e TRACK |
| `app/config/config.php` | nome, contatti, link, cartella e ora della cache |
| `app/config/services.json` | servizi, dataset, filtri, testi |
| `app/templates/` | HTML delle pagine (Twig) |
| `app/Dati.php` | scarica i dataset e li tiene in cache |
| `app/Calendario.php` | filtri, mese e risultati del calendario |
| `app/Ricerca.php` | ricerca dei servizi in home |
| `app/Statistiche.php` | registra le visite |
| `mappa.js`, `segnala.js` | mappe; copia del codice prima di una segnalazione |

Indirizzi: `?service=<id>`, `?sheet=<id>&obj_id=<codice>`, `?main=about`, `?q=<ricerca>`.

### Cache dei dati

I dataset si riscaricano alla prima visita dopo ognuno degli orari indicati in
`aggiorna_alle`, per esempio `['04:00', '14:00']`. Se il portale dà un errore
temporaneo si riprova subito una volta. Se non risponde si usa la copia precedente e
si riprova dopo 10 minuti. Per forzare un aggiornamento: aggiungere un'ora appena
passata, aprire la pagina, toglierla.

### Statistiche

Ogni visita è una riga di un file CSV mensile nella cartella `statistiche`, che si
apre con Excel o LibreOffice: data, ora, pagina, codice dell'oggetto, filtri,
giorno, ricerca, se la pagina è incorporata, se è un bot, esito HTTP. Con htmx ogni
filtro scelto è una riga. I testi scritti a mano si registrano solo se danno
risultati. I file più vecchi di `statistiche_mesi` vengono eliminati.

Non si salvano cookie, browser o IP completi. Con `statistiche_ip` si aggiunge l'IP
con le ultime parti azzerate (`93.45.0.0`): prima di attivarlo, verificare base
giuridica e informativa con il responsabile della protezione dei dati.

### Incorporare un servizio in un altro sito

1. In `services.json` aggiungere `"allowEmbed": true` al servizio con calendario.
2. In `config.php` indicare i siti ammessi in `siti_autorizzati`.
3. Nella pagina che lo ospita:

```html
<iframe src="https://www.esempio-ente.it/comune-in-chiaro/?service=cerca-interventi&amp;embed=true"
        title="Cerca Interventi" style="width: 100%; height: 900px; border: 0"
        loading="lazy" allow="geolocation"></iframe>
```

Si vedono filtri, calendario e risultati, senza intestazione e footer.

## Aggiungere un servizio

Ogni servizio è una voce di `services.json`. Conviene copiare quella di esempio
più vicina e cambiarla.

### Voci comuni

| Voce | Note |
|---|---|
| `id` | usato nell'indirizzo |
| `type` | `service` (compare in home) o `sheet` (scheda, non compare) |
| `template` | `calendario` o `scheda`. Un `service` senza template è solo una card con un `link` |
| `title`, `desc` | titolo e frase breve |
| `link`, `tags`, `new` | card in home: indirizzo, parole chiave, etichetta "New" |
| `alert` | `{typeAlert, text}`: riquadro in alto (`info`, `success`, `warning`, `danger`) |
| `allowEmbed` | `true` = si può incorporare in altri siti (solo template `calendario`) |
| `datasets` | elenco dei dataset |

### Dataset

| Voce | Note |
|---|---|
| `alias` | nome usato nel resto della configurazione |
| `nameDataset`, `url` | nome e pagina mostrati in "Elenco dei Dataset usati" |
| `fetch` | indirizzo HTTPS del file JSON o GeoJSON |
| `key` | campo che contiene il codice dell'oggetto, anche nei GeoJSON (senza `properties.`) |
| `map` | `true` = GeoJSON che la mappa può scaricare |

### Template `calendario`

| Voce | Note |
|---|---|
| `calendar` | alias del dataset principale |
| `dateField` | campo con la data (`2026-11-05` o `05/11/2026`), se il dataset è un elenco JSON o un GeoJSON. Senza, il dataset deve avere la forma `{"giorni": {"2026-11-05": {"interventi": [...]}}}` |
| `card` | cosa mostrare in ogni risultato: `title` (obbligatorio); facoltativi `badge`, `done` (valore del badge mostrato in verde) e `fields` (`field`, `label`, `icon`, `date`) |
| `filters` | facoltativo: `field`, `param` (nome nell'indirizzo), `label`, `all`; con `"search": true` è una casella di testo |
| `filters[].map` | facoltativo: sceglie il valore da una mappa. `alias`, `field`, `label`, `title`, `popup` (testo del link sulla zona) |
| `points` | facoltativo: punti sulla mappa del risultato, presi da un altro dataset con `key`, `lat` e `lon`. `alias`; `field` = campo del risultato da cercare; `label` = campi da mostrare; `type` = facoltativo, i due campi che devono coincidere |
| `legend` | facoltativo: legenda del pallino, di base "Risultati presenti" |
| `intro` | testo che si apre con il pulsante (i) |
| `alert.map` | facoltativo: pulsante che apre una mappa. `alias`, `label`, `title` |

Se i risultati hanno già `lat` e `lon`, o sono punti di un GeoJSON, la mappa compare
senza configurare `points`. Per ogni giorno si mostrano al massimo 100 risultati.
Se il dataset ha `generated_at`, la pagina mostra "Ultimo aggiornamento".

Bastano poche voci per un servizio completo:

```json
{
  "id": "eventi",
  "type": "service",
  "template": "calendario",
  "title": "Eventi",
  "desc": "Gli eventi del territorio.",
  "link": "?service=eventi",
  "calendar": "eventi",
  "dateField": "data_inizio",
  "card": { "title": "nome" },
  "datasets": [
    {
      "alias": "eventi",
      "nameDataset": "Eventi",
      "url": "https://dati.esempio-ente.it/dataset/eventi",
      "fetch": "https://dati.esempio-ente.it/dataset/eventi/download/eventi.json"
    }
  ]
}
```

### Template `scheda`

| Voce | Note |
|---|---|
| `hero` | immagine di testata |
| `titleDataset`, `titleField` | da dove leggere il titolo; se il codice non c'è, la pagina risponde 404 |
| `category`, `lastUpdate` | `{alias, field}` |
| `datasets[].is_infoGroup`, `infoGroupPosition` | mostra il dataset come riquadro, in quell'ordine |
| `datasets[].fields` | facoltativo: campi ed etichette, es. `{"altezza": "Altezza (m)"}`. Senza, li mostra tutti |
| `datasets[].list` | mostra il dataset come elenco: `title`, `columns`, `empty` |

## Pubblicare una versione

1. Aggiornare `CHANGELOG.md` e `version_service` in `config.example.php`.
2. Su GitHub: *Releases → Draft a new release*, creare il tag (es. `v2.1.0`) e pubblicare.
   Nelle note indicare le voci nuove di configurazione e, se la versione non è
   compatibile con la precedente, scriverlo in cima con i passaggi da seguire.
3. Dopo circa un minuto lo zip per il server compare tra gli allegati.

I numeri di versione indicano cosa aspettarsi: `2.0.1` corregge errori, `2.1.0`
aggiunge funzioni, `3.0.0` non è compatibile con la configurazione precedente.

## Dipendenze

Sono tutte comprese nello zip della release: sul server non si installa nulla.

| Libreria | Versione | Licenza | Dove |
|---|---|---|---|
| [Bootstrap Italia](https://italia.github.io/bootstrap-italia/) | 2.18.3 | BSD-3-Clause | `assets/dist/` (`css`, `js`, `svg`) |
| [Leaflet](https://leafletjs.com/) | 1.9.4 | BSD-2-Clause | `assets/dist/leaflet/` |
| [htmx](https://htmx.org/) | 2.0.11 | 0BSD | `assets/dist/js/` |
| [Twig](https://twig.symfony.com/) | 3.32.1 | BSD-3-Clause | `app/vendor/` |
| Symfony [polyfill-ctype](https://github.com/symfony/polyfill-ctype), [polyfill-mbstring](https://github.com/symfony/polyfill-mbstring), [deprecation-contracts](https://github.com/symfony/deprecation-contracts) | 1.37.0, 1.44.1, 3.8.1 | MIT | `app/vendor/` (richieste da Twig) |
| Font [Titillium Web](https://fonts.google.com/specimen/Titillium+Web) e [Lora](https://fonts.google.com/specimen/Lora) | | OFL-1.1 | `assets/dist/fonts/` |
| Font [Roboto Mono](https://fonts.google.com/specimen/Roboto+Mono) | | Apache-2.0 | `assets/dist/fonts/` |

Per aggiornarle:

- **PHP:** `composer update --working-dir=app`, che cambia `app/composer.lock`.
  `composer audit --working-dir=app` segnala le vulnerabilità note.
- **CSS e JavaScript:** sostituire i file con quelli della nuova versione ufficiale.

Poi si controllano le pagine, si corregge questa tabella e si pubblica una nuova versione.

Le mappe usano i dati di [OpenStreetMap](https://www.openstreetmap.org/copyright).

## Licenza

Codice [AGPL-3.0](LICENCE), sviluppato dal Comune di Montelupo Fiorentino.
