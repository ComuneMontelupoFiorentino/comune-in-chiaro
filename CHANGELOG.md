# Novità

## 2.0.0-beta.3

- Statistiche di accesso in file CSV mensili: pagina, codice dell'oggetto, filtri, giorno, ricerca, bot. IP facoltativo e sempre mascherato.
- Incorporamento in altri siti con `embed=true`, per i servizi con `allowEmbed` e solo dai siti in `siti_autorizzati`.
- `aggiorna_alle` accetta più orari.
- Se il portale dà un errore temporaneo si riprova subito una volta.

**Passare dalla beta.2:** aggiungere a `config.php` le voci `siti_autorizzati`, `statistiche`, `statistiche_mesi` e `statistiche_ip`, copiandole da `config.example.php`. Senza, le due funzioni restano spente.

## 2.0.0-beta.2

Il template `calendario` ora va bene per qualunque servizio, non solo per le manutenzioni.

- Legge anche un normale elenco JSON o un GeoJSON: basta indicare il campo della data in `dateField`.
- `points`, `filters`, `card.badge` e `card.fields` sono facoltativi.
- La mappa del risultato compare da sola se i dati hanno `lat` e `lon`.
- Testi generici, che si possono cambiare con `legend` e `filters[].map.popup`.
- Al massimo 100 risultati per giorno, per non creare pagine troppo pesanti.

**Passare dalla beta.1:** in `points` aggiungere `"label": ["category", "name_area"]` per avere le stesse etichette sulla mappa; `legend` e `popup` per gli stessi testi di prima.

## 2.0.0-beta.1

Le pagine ora arrivano già compilate dal server: i dati li legge PHP, non più il browser.

### Nuovo
- Template [Twig](https://twig.symfony.com/) riutilizzabili: `calendario` e `scheda`. Un servizio si aggiunge da `services.json`, senza creare pagine PHP o script.
- Dati scaricati una volta al giorno e tenuti in cache sul server. Se il portale non risponde si usa l'ultima copia.
- Filtri che si restringono a vicenda e calendario che si aggiorna senza ricaricare la pagina, con [htmx](https://htmx.org/). Funzionano anche senza JavaScript.
- Indirizzi condivisibili per ricerche, giorni e filtri.
- Zip pronto da caricare sul server, allegato a ogni release.

### Rimosso
- `api/opendata_relay.php`: gli indirizzi dei dataset stanno solo nella configurazione.
- `OpenData`, `ServiceHead` e gli altri script di caricamento, Turf.
- Lettore di QR code (`scan=true`): basta la fotocamera del telefono.
- Incorporamento e statistiche di accesso, riportati nella 2.0.0-beta.3.

### Limiti noti
Risolti nella 2.0.0-beta.2.
- Il template `calendario` legge solo JSON nella forma `{"giorni": {"2026-11-05": {"interventi": [...]}}}`.
- Nel template `calendario` la voce `points` è obbligatoria.
- Alcuni testi del calendario parlano ancora di manutenzioni e interventi.

### Passare dalla 1.x
La configurazione è cambiata: non copiare la nuova versione sopra la vecchia. Installarla in una cartella nuova, compilare `config.php` e `services.json` partendo dai file `.example` e sostituire la vecchia cartella quando tutto funziona. Gli indirizzi `?service=`, `?sheet=` e `?main=about` restano gli stessi.

## 1.2.0 (beta)

Ultima versione con i dati caricati dal browser.
