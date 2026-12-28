<?php

/**
 * =============================================================================
 * opendata_relay.php
 * =============================================================================
 *
 * Relay minimale, SAME-ORIGIN, verso il portale CKAN. Usato come UNICO
 * endpoint (non piu' come fallback) per i dataset i cui link di download non
 * restituiscono Access-Control-Allow-Origin, quindi non chiamabili
 * direttamente dal browser via fetch().
 *
 * NESSUNA CACHE LOCALE: ogni richiesta interroga sempre CKAN in tempo reale.
 * Scelta intenzionale, dato che il portale CKAN non cambiera' (niente doppio
 * tentativo diretto+relay) e i dati (es. piani di manutenzione giornalieri)
 * cambiano spesso: meglio dati sempre freschi che una cache da invalidare.
 * Se in futuro servisse ridurre il carico su CKAN, la cache di OpenData nel
 * browser (campo "cache" del dataset in services.json) resta comunque
 * disponibile e configurabile senza toccare questo file.
 *
 * Uso in services.json (endpoint singolo, non piu' array):
 *
 *   "fetch": "api/opendata_relay.php?u=https%3A%2F%2Fdati.esempio-ente.it%2F..."
 *
 * Perche' funziona senza CORS: la richiesta browser -> questo file e'
 * SAME-ORIGIN (stesso dominio dell'app). La richiesta questo file -> CKAN e'
 * server-to-server (curl): CORS e' un vincolo applicato solo dai browser,
 * quindi qui non esiste alcun blocco.
 * =============================================================================
 */

declare(strict_types=1);

// Solo questi host sono inoltrabili: protezione anti-SSRF, non rimuovere
// anche se il portale "resta inalterato" — protegge comunque da un uso
// improprio del parametro "u" (es. per raggiungere host interni della rete).
// DA COMPILARE con l'host del proprio portale, es. ['dati.esempio-ente.it'].
// Finche' la lista e' vuota il relay rifiuta ogni richiesta (403).
const ALLOWED_HOSTS = [];

const CONNECT_TIMEOUT = 8;   // secondi
const TIMEOUT         = 15;  // secondi (totale)
const MAX_REDIRECTS   = 5;

// Tipi di contenuto che ci si aspetta da un portale opendata CKAN.
// Qualunque altro Content-Type restituito dalla sorgente viene
// forzato a un download generico invece di essere ripropagato cosi'
// com'e' (difesa in profondita': non ci si fida ciecamente di cosa
// risponde l'host remoto, anche se e' in whitelist).
const ALLOWED_CONTENT_TYPES = [
    'application/json',
    'application/geo+json',
    'application/geojson',
    'text/csv',
    'application/csv',
    'application/xml',
    'text/xml',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
];

// Limite alla dimensione della risposta scaricata, per evitare che
// una risposta enorme (o un uso ripetuto malevolo del relay) esaurisca
// la memoria del processo PHP. Regola il valore in base ai dataset
// piu' pesanti che ti aspetti di dover servire.
const MAX_RESPONSE_BYTES = 100 * 1024 * 1024; // 100 MB

// Se la rete interna esce su internet solo tramite un proxy aziendale,
// impostalo qui (altrimenti lasciare vuoto).
const OUTBOUND_PROXY = '';   // es. 'http://proxy.intra:8080'

header('X-Content-Type-Options: nosniff');

function fail(int $status, string $msg, string $detail = ''): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $msg, 'status' => $status, 'detail' => $detail], JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    fail(405, 'metodo non consentito');
}

$target = isset($_GET['u']) ? (string) $_GET['u'] : '';
if ($target === '') {
    fail(400, 'parametro "u" mancante');
}

/* ---------------------------------------------------------------------------
 * Validazione URL + allowlist host (anti-SSRF)
 * ---------------------------------------------------------------------- */
$parts = parse_url($target);

if (
    $parts === false
    || empty($parts['scheme']) || empty($parts['host'])
    || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
    || !in_array(strtolower($parts['host']), ALLOWED_HOSTS, true)
) {
    fail(403, 'host non consentito');
}

/**
 * Verifica che un URL abbia scheme http/https e host in ALLOWED_HOSTS.
 * Usata sia sull'URL iniziale sia su ogni singolo redirect: un redirect
 * NON e' automaticamente fidato solo perche' la richiesta di partenza
 * lo era (SSRF via redirect altrimenti bypassa la whitelist).
 */
function isAllowedUrl(string $url): bool
{
    $parts = parse_url($url);

    return
        $parts !== false
        && !empty($parts['scheme']) && !empty($parts['host'])
        && in_array(strtolower($parts['scheme']), ['http', 'https'], true)
        && in_array(strtolower($parts['host']), ALLOWED_HOSTS, true);
}

/* ---------------------------------------------------------------------------
 * Richiesta verso CKAN (server-to-server: nessun vincolo CORS qui).
 * Nessuna cache: ogni chiamata rifà sempre la fetch da CKAN.
 *
 * IMPORTANTE: CURLOPT_FOLLOWLOCATION e' disattivato apposta. I redirect
 * vengono seguiti manualmente, uno alla volta, RIVALIDANDO l'host della
 * destinazione ad ogni hop contro ALLOWED_HOSTS. Se si lasciasse fare
 * a cURL in automatico, un redirect verso un host arbitrario (anche
 * partendo da un URL iniziale legittimo) bypasserebbe completamente la
 * whitelist: e' un vettore SSRF concreto, non solo teorico.
 * ---------------------------------------------------------------------- */
$currentUrl = $target;
$body = false;
$err = '';
$code = 0;
$ctype = '';

for ($hop = 0; $hop <= MAX_REDIRECTS; $hop++) {

    if (!isAllowedUrl($currentUrl)) {
        fail(403, 'host non consentito', 'redirect verso host non in whitelist');
    }

    $ch = curl_init($currentUrl);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,   // gestito manualmente, vedi sopra
        CURLOPT_HEADER         => false,
        CURLOPT_CONNECTTIMEOUT => CONNECT_TIMEOUT,
        CURLOPT_TIMEOUT        => TIMEOUT,
        CURLOPT_HTTPHEADER     => ['Accept: application/json, application/geo+json, */*'],
        CURLOPT_USERAGENT      => 'comune-in-chiaro-opendata-relay/1.0',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        // Interrompe il download se supera il limite, invece di
        // caricare tutto in memoria e scoprirlo solo dopo.
        CURLOPT_NOPROGRESS       => false,
        CURLOPT_XFERINFOFUNCTION => static function ($resource, $downloadSize, $downloaded, $uploadSize, $uploaded): int {
            return $downloaded > MAX_RESPONSE_BYTES ? 1 : 0; // != 0 abortisce il transfer
        },
    ]);

    if (OUTBOUND_PROXY !== '') {
        curl_setopt($ch, CURLOPT_PROXY, OUTBOUND_PROXY);
    }

    $result = curl_exec($ch);
    $err    = curl_error($ch);
    $code   = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $ctype  = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    $location = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    curl_close($ch);

    if ($result === false) {
        fail(502, 'opendata non raggiungibile', $err !== '' ? $err : 'download interrotto (limite dimensione superato?)');
    }

    // 3xx con Location: valida il prossimo hop e ripeti il ciclo.
    if ($code >= 300 && $code < 400 && $location) {
        // parse_url puo' restituire path relativi da alcuni server:
        // risolviamo rispetto all'URL corrente prima di validare.
        $currentUrl = (string) $location;
        continue;
    }

    $body = $result;
    break;
}

if ($body === false || $code === 0) {
    fail(502, 'opendata non raggiungibile', $err);
}

if ($code >= 400) {
    fail($code, 'errore dalla sorgente opendata', 'HTTP ' . $code);
}

// Whitelist del Content-Type: qualunque tipo non atteso viene forzato
// a download generico invece di essere ripropagato cosi' com'e'.
$ctypeBase = strtolower(trim(explode(';', $ctype)[0] ?? ''));

if ($ctypeBase === '' || !in_array($ctypeBase, ALLOWED_CONTENT_TYPES, true)) {
    $ctype = 'application/octet-stream';
} elseif ($ctype === '') {
    $ctype = 'application/json; charset=utf-8';
}

/* ---------------------------------------------------------------------------
 * Risposta (nessuna scrittura su cache: nessun file, nessuna cartella).
 * Nessun header CORS: la richiesta browser -> questo file e' SAME-ORIGIN.
 * ---------------------------------------------------------------------- */
header('Content-Type: ' . $ctype);
echo $body;
