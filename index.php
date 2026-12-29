<?php
declare(strict_types=1);

require __DIR__ . '/app/Dati.php';
require __DIR__ . '/app/Ricerca.php';
require __DIR__ . '/app/Calendario.php';
require __DIR__ . '/app/Statistiche.php';

date_default_timezone_set('Europe/Rome');

header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(self), camera=(), microphone=()');
header('Cross-Origin-Opener-Policy: same-origin');
header('Cross-Origin-Resource-Policy: same-origin');
$csp = "default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org; font-src 'self' data:; "
    . "style-src 'self' 'unsafe-inline'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'";
header("Content-Security-Policy: $csp");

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
$twig->addGlobal('incorporata', false);

$statistiche = new Statistiche($config['statistiche'] ?? '', $config['statistiche_ip'] ?? false, $config['statistiche_mesi'] ?? 12);
$visita = [];

function mostra(Twig\Environment $twig, string $template, array $dati = [], int $stato = 200): never
{
    global $statistiche, $visita;
    $statistiche->registra($visita, $stato);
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
    $visita = ['pagina' => 'home', 'ricerca' => $q === '' ? '' : ($visibili ? $q : '(nessun risultato)')];
    mostra($twig, 'home', ['attiva' => 'home', 'servizi' => $visibili, 'q' => $q]);
}
if (parametro('main') === 'about') {
    $visita = ['pagina' => 'about'];
    mostra($twig, 'about', ['attiva' => 'about']);
}

// Servizio o scheda: deve esistere in services.json e avere un template
$tipo = isset($_GET['service']) ? 'service' : 'sheet';
$pagina = array_column($servizi, null, 'id')[parametro($tipo)] ?? null;

if ($pagina === null || $pagina['type'] !== $tipo || !isset($pagina['template'])) {
    mostra($twig, 'messaggio', ['titolo' => 'Pagina non trovata', 'testo' => 'La pagina richiesta non esiste.'], 404);
}

$visita = ['pagina' => $pagina['id']];

// Incorporamento in un altro sito: ?service=...&embed=true
$siti = $config['siti_autorizzati'] ?? [];
if (parametro('embed') === 'true' && ($pagina['allowEmbed'] ?? false) && $siti) {
    header_remove('X-Frame-Options'); // non ammette un elenco di siti: decide la CSP
    header('Content-Security-Policy: ' . str_replace("frame-ancestors 'none'", 'frame-ancestors ' . implode(' ', $siti), $csp));
    $twig->addGlobal('incorporata', true);
    $visita['incorporata'] = 'si';
}

$cache = $config['cache'];
if (!is_dir($cache)) {
    @mkdir($cache, 0750);
}
if (!is_writable($cache)) {
    http_response_code(500);
    exit('PHP non riesce a scrivere nella cartella della cache (voce "cache" in app/config/config.php).');
}
// Ultimo orario di aggiornamento gia' passato: le copie precedenti vanno rinnovate
$orari = [];
foreach ((array) $config['aggiorna_alle'] as $ora) {
    array_push($orari, strtotime("today $ora"), strtotime("yesterday $ora"));
}
$dati = new Dati($cache, max(array_filter($orari, fn($t) => $t <= time())));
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
    $record = Calendario::record($json, $pagina['dateField'] ?? null);
    $filtri = $pagina['filters'] ?? [];
    $scelte = array_map(fn($f) => mb_substr(parametro($f['param']), 0, 100), array_column($filtri, null, 'field'));
    $vista = Calendario::prepara($record, $scelte, parametro('mese'), parametro('giorno'));

    // Il testo scritto a mano si registra solo se ha dato risultati: potrebbe contenere di tutto
    $usati = array_filter($scelte);
    $visita['filtri'] = $vista['totale']
        ? implode(', ', array_map(fn($f) => $f['label'] . ': ' . $usati[$f['field']], array_filter($filtri, fn($f) => isset($usati[$f['field']]))))
        : '(nessun risultato)';
    $visita['giorno'] = $vista['giorno'];

    // Punti sulla mappa: dal dataset "points" se c'e', altrimenti da lat e lon del risultato
    $punti = $pagina['points'] ?? null;
    $oggetti = [];
    if ($punti && $vista['risultati']) {
        $dati->aggiorna([$datasets[$punti['alias']]]);
        $codici = array_unique(array_map('strval', array_column($vista['risultati'], $punti['field'])));
        $oggetti = $dati->righePerCodice($datasets[$punti['alias']], $codici) ?? [];
    }
    foreach ($vista['risultati'] as &$r) {
        $suoi = $punti ? $oggetti[(string) ($r[$punti['field']] ?? '')] ?? [] : [$r];
        if (isset($punti['type'])) {
            $suoi = array_filter($suoi, fn($o) => ($o[$punti['type'][0]] ?? null) === ($r[$punti['type'][1]] ?? null));
        }
        $r['punti'] = array_values(array_filter($suoi, fn($o) => is_numeric($o['lat'] ?? null) && is_numeric($o['lon'] ?? null)));
    }
    unset($r);
    mostra($twig, 'calendario', ['pagina' => $pagina, 'scelte' => $scelte, 'vista' => $vista,
        'filtriAperti' => isset($_SERVER['HTTP_HX_REQUEST']) && array_intersect_key($_GET, array_column($filtri, null, 'param')) !== [],
        'aggiornato' => $json['generated_at'] ?? '']);
}

// Scheda di un oggetto
$id = parametro('obj_id');
if (!preg_match('/^[A-Za-z0-9_-]{1,50}$/', $id)) {
    mostra($twig, 'messaggio', ['titolo' => 'Richiesta non valida', 'testo' => 'Il codice manca o non è corretto.'], 400);
}
$visita['codice'] = strtoupper($id);
$dati->aggiorna($datasets);
$righe = array_map(fn($ds) => $dati->righe($ds, $id), $datasets);

if ($righe[$pagina['titleDataset']] === null) {
    mostra($twig, 'messaggio', $nonDisponibile, 503);
}
if ($righe[$pagina['titleDataset']] === []) {
    mostra($twig, 'messaggio', ['titolo' => 'Codice non trovato', 'testo' => 'Nessun elemento con codice ' . strtoupper($id) . '.'], 404);
}
mostra($twig, $pagina['template'], ['pagina' => $pagina, 'dati' => $righe, 'id' => strtoupper($id)]);
