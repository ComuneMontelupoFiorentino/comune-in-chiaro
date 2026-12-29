# Novità

## 2.0.1

- Bootstrap Italia aggiornato dalla 2.17.5 alla 2.18.3.
- `.htaccess` nella cartella principale: niente elenco delle cartelle, metodi TRACE e TRACK disattivati.
- README: come aggiornare senza perdere configurazione e dati, elenco completo delle dipendenze.
- Al passaggio del mouse le icone di link e frecce restano visibili e i pulsanti rossi restano rossi.
- Accessibilità: più contrasto per la X di chiusura delle finestre e per i testi piccoli di "Cos'è", titoli dei link dell'intestazione corretti.
- Accessibilità da tastiera e con lettore di schermo: nel calendario il focus non si perde quando cambiano mese, giorno o filtri e il numero di risultati viene annunciato; "Elenco dei dataset" e "Segnala un disservizio" si aprono anche con la barra spaziatrice e i link nella finestra "Dataset usati" si raggiungono con Tab.
- Tolta dalla pagina "Cos'è" la versione di Bootstrap Italia, che non era corretta.

**Passare dalla 2.0.0:** sovrascrivere i file e mettere `2.0.1` in `version_service` di `config.php`.

## 2.0.0

Le pagine ora arrivano già compilate dal server: i dati li legge PHP, non più il browser.

### Nuovo
- Template [Twig](https://twig.symfony.com/) riutilizzabili: `calendario` e `scheda`. Un servizio si aggiunge da `services.json`, senza creare pagine PHP o script.
- `calendario` va bene per qualunque dataset con una data: elenco JSON, GeoJSON o JSON già diviso per giorno.
- Filtri che si restringono a vicenda e calendario che si aggiorna senza ricaricare la pagina, con [htmx](https://htmx.org/). Funzionano anche senza JavaScript.
- Dati scaricati agli orari scelti (`aggiorna_alle`) e tenuti in cache sul server. Se il portale non risponde si usa l'ultima copia.
- Indirizzi condivisibili per ricerche, giorni e filtri.
- Statistiche di accesso in file CSV mensili: pagina, codice dell'oggetto, filtri, giorno, ricerca, bot. IP facoltativo e sempre mascherato.
- Incorporamento in altri siti con `embed=true`, per i servizi con `allowEmbed` e solo dai siti in `siti_autorizzati`.
- Zip pronto da caricare sul server, allegato alla release.

### Migliorato
- Accessibilità: contrasto del giorno scelto nel calendario, contenuto principale e sezioni riconoscibili dai lettori di schermo.
- Foglio di stile senza le regole non più usate.

### Rimosso
- `api/opendata_relay.php`: gli indirizzi dei dataset stanno solo nella configurazione.
- `OpenData`, `ServiceHead` e gli altri script di caricamento, Turf.
- Lettore di QR code (`scan=true`): basta la fotocamera del telefono.

### Passare dalla 1.x
La configurazione è cambiata: non copiare la nuova versione sopra la vecchia. Installarla in una cartella nuova, compilare `config.php` e `services.json` partendo dai file `.example` e sostituire la vecchia cartella quando tutto funziona. Gli indirizzi `?service=`, `?sheet=` e `?main=about` restano gli stessi.

## 1.2.0 (beta)

Ultima versione con i dati caricati dal browser.
