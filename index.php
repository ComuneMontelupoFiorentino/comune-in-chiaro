<?php
declare(strict_types=1);

require __DIR__ . '/app/Dati.php';
require __DIR__ . '/app/Ricerca.php';
require __DIR__ . '/app/Calendario.php';

date_default_timezone_set('Europe/Rome');

header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(self), camera=(), microphone=()');
header('Cross-Origin-Opener-Policy: same-origin');
header('Cross-Origin-Resource-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org; font-src 'self' data:; "
    . "style-src 'self' 'unsafe-inline'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'");

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}

foreach (['vendor/autoload.php', 'config/config.php', 'config/services.json'] as $file) {
    if (!is_file(__DIR__ . "/app/$file")) {
        http_response_code(500);
        exit("Installazione incompleta: manca app/$file. Vedi README.md.");
    }
}
$config = require __DIR__ . '/app/config/config.php';
require __DIR__ . '/app/vendor/autoload.php';
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader(__DIR__ . '/app/templates'));
$twig->addGlobal('config', $config);

function mostra(Twig\Environment $twig, string $template, array $dati = [], int $stato = 200): never
{
    http_response_code($stato);
    exit($twig->render("$template.twig", $dati));
}

function parametro(string $nome): string
{
    return is_string($_GET[$nome] ?? null) ? trim($_GET[$nome]) : '';
}

$servizi = json_decode(file_get_contents(__DIR__ . '/app/config/services.json'), true, 512, JSON_THROW_ON_ERROR);

// Home e Cos'e'
if (array_intersect_key($_GET, ['main' => 1, 'sheet' => 1, 'service' => 1]) === []) {
    $q = mb_substr(parametro('q'), 0, 100);
    $visibili = array_filter($servizi, fn($s) => $s['type'] === 'service' && Ricerca::trova($s, $q));
    mostra($twig, 'home', ['attiva' => 'home', 'servizi' => $visibili, 'q' => $q]);
}
if (parametro('main') === 'about') {
    mostra($twig, 'about', ['attiva' => 'about']);
}

// Servizio o scheda: deve esistere in services.json e avere un template
$tipo = isset($_GET['service']) ? 'service' : 'sheet';
$pagina = array_column($servizi, null, 'id')[parametro($tipo)] ?? null;

if ($pagina === null || $pagina['type'] !== $tipo || !isset($pagina['template'])) {
    mostra($twig, 'messaggio', ['titolo' => 'Pagina non trovata', 'testo' => 'La pagina richiesta non esiste.'], 404);
}

$cache = $config['cache'];
if (!is_dir($cache)) {
    @mkdir($cache, 0750);
}
if (!is_writable($cache)) {
    http_response_code(500);
    exit('PHP non riesce a scrivere nella cartella della cache (voce "cache" in app/config/config.php).');
}
$aggiornamento = strtotime('today ' . $config['aggiorna_alle']);
if ($aggiornamento > time()) {
    $aggiornamento = strtotime('yesterday ' . $config['aggiorna_alle']);
}
$dati = new Dati($cache, $aggiornamento);
$datasets = array_column($pagina['datasets'], null, 'alias');
$nonDisponibile = ['titolo' => 'Dati non disponibili', 'testo' => 'Il portale dei dati aperti non risponde. Riprova più tardi.'];

// Dati di una mappa: solo i dataset con "map": true
if (isset($_GET['geojson'])) {
    $ds = $datasets[parametro('geojson')] ?? null;
    if (!($ds['map'] ?? false)) {
        http_response_code(404);
        exit;
    }
    $dati->aggiorna([$ds]);
    if (!is_file($dati->file($ds))) {
        http_response_code(503);
        exit;
    }
    ini_set('zlib.output_compression', '1');
    header('Content-Type: application/geo+json');
    header('Cache-Control: public, max-age=3600');
    readfile($dati->file($ds));
    exit;
}

if ($pagina['template'] === 'calendario') {
    $dati->aggiorna([$datasets[$pagina['calendar']]]);
    $json = $dati->json($datasets[$pagina['calendar']]);
    if ($json === null) {
        mostra($twig, 'messaggio', $nonDisponibile, 503);
    }
    $record = Calendario::record($json);
    $scelte = array_map(fn($f) => mb_substr(parametro($f['param']), 0, 100), array_column($pagina['filters'], null, 'field'));
    $vista = Calendario::prepara($record, $scelte, parametro('mese'), parametro('giorno'));

    // Punti sulla mappa di ogni risultato
    $punti = $pagina['points'];
    if ($vista['risultati']) {
        $dati->aggiorna([$datasets[$punti['alias']]]);
    }
    foreach ($vista['risultati'] as &$r) {
        $oggetti = $dati->righe($datasets[$punti['alias']], (string) $r[$punti['field']]) ?? [];
        $r['punti'] = array_values(array_filter($oggetti, fn($o) => $o[$punti['type'][0]] === $r[$punti['type'][1]]));
    }
    unset($r);
    mostra($twig, 'calendario', ['pagina' => $pagina, 'scelte' => $scelte, 'vista' => $vista,
        'filtriAperti' => isset($_SERVER['HTTP_HX_REQUEST']) && array_intersect_key($_GET, array_column($pagina['filters'], null, 'param')) !== [],
        'aggiornato' => $json['generated_at'] ?? '']);
}

// Scheda di un oggetto
$id = parametro('obj_id');
if (!preg_match('/^[A-Za-z0-9_-]{1,50}$/', $id)) {
    mostra($twig, 'messaggio', ['titolo' => 'Richiesta non valida', 'testo' => 'Il codice manca o non è corretto.'], 400);
}
$dati->aggiorna($datasets);
$righe = array_map(fn($ds) => $dati->righe($ds, $id), $datasets);

if ($righe[$pagina['titleDataset']] === null) {
    mostra($twig, 'messaggio', $nonDisponibile, 503);
}
if ($righe[$pagina['titleDataset']] === []) {
    mostra($twig, 'messaggio', ['titolo' => 'Codice non trovato', 'testo' => 'Nessun elemento con codice ' . strtoupper($id) . '.'], 404);
}
mostra($twig, $pagina['template'], ['pagina' => $pagina, 'dati' => $righe, 'id' => strtoupper($id)]);
