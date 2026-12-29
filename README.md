# Comune in Chiaro

[![License: AGPL v3](https://img.shields.io/badge/License-AGPL_v3-blue.svg)](LICENCE)
[![Bootstrap Italia](https://img.shields.io/badge/Bootstrap_Italia-2.18.1-blue)](https://italia.github.io/bootstrap-italia/)

Servizi per consultare i dati aperti di un ente: calendari con filtri e mappe,
schede di singoli oggetti. Un servizio si aggiunge descrivendolo in un file JSON,
senza scrivere pagine o script.

> Il repository contiene **valori di esempio**: dataset, contatti e link dell'ente
> vanno compilati nella configurazione.

## Requisiti

- PHP 8.1 o superiore, con le estensioni cURL e iconv
- una cartella in cui PHP possa scrivere, per la copia dei dati e le statistiche
- Apache con `.htaccess` attivi. Su altri server bisogna vietare a mano l'accesso
  dal web alla cartella `app/`

Non servono database, Node o operazioni pianificate.

## Installazione

1. Scaricare lo zip `comune-in-chiaro-<versione>.zip` dalla pagina
   [Releases](../../releases), non "Source code": solo il primo contiene le librerie PHP.
2. In `app/config/` copiare i due file di esempio e compilarli:
   - `config.example.php` → `config.php`
   - `services.example.json` → `services.json`
3. Caricare la cartella sul server.
4. Dare a PHP il permesso di scrivere in `app/cache` e `app/statistiche`, oppure
   indicare altre cartelle in `config.php` (non raggiungibili dal web).
5. Verificare che `app/config/services.json` aperto dal browser dia **errore 403**.

Per provarlo sul proprio PC: `php -S localhost:8000` (ignora `.htaccess`, quindi
non va usato in produzione).

### Dal codice sorgente

```
composer install --working-dir=app --no-dev
```

### Aggiornamento

Sostituire tutti i file tranne `app/config/config.php` e `app/config/services.json`,
che non sono compresi nelle release. Leggere prima il [CHANGELOG](CHANGELOG.md).

## Com'è fatto

| File | Cosa fa |
|---|---|
| `index.php` | controlla la richiesta e sceglie il template |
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
`aggiorna_alle`, per esempio `['04:00', '14:00']`. Se il portale dà un errore temporaneo si riprova subito una volta. Se non risponde si usa la copia precedente e si
riprova dopo 10 minuti. Per forzare un aggiornamento: aggiungere un'ora appena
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
2. Su GitHub: *Releases → Draft a new release*, creare il tag (es. `v2.0.0`) e pubblicare.
3. Dopo circa un minuto lo zip per il server compare tra gli allegati.

Le librerie PHP si aggiornano con `composer update --working-dir=app`, poi si
pubblica una nuova versione.

## Librerie incluse

| Libreria | Licenza |
|---|---|
| [Bootstrap Italia](https://italia.github.io/bootstrap-italia/) | BSD-3-Clause |
| [Twig](https://twig.symfony.com/) | BSD-3-Clause |
| [Leaflet](https://leafletjs.com/) | BSD-2-Clause |
| [htmx](https://htmx.org/) | 0BSD |

Le mappe usano i dati di [OpenStreetMap](https://www.openstreetmap.org/copyright).

## Licenza

Codice [AGPL-3.0](LICENCE), sviluppato dal Comune di Montelupo Fiorentino.
