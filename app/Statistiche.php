<?php
declare(strict_types=1);

/**
 * Registra le visite in un file CSV al mese, che si apre con Excel o LibreOffice.
 * Non salva cookie, browser o IP completi: l'IP, se attivato, ha le ultime parti azzerate.
 * Un errore qui non blocca mai la pagina.
 */
final class Statistiche
{
    private const COLONNE = ['data', 'ora', 'pagina', 'codice', 'filtri', 'giorno', 'ricerca', 'incorporata', 'bot', 'esito', 'ip'];

    /** @param string $cartella vuota = statistiche spente */
    public function __construct(private string $cartella, private bool $conIp, private int $mesi) {}

    /** @param array<string, string> $visita valori delle colonne che cambiano da pagina a pagina */
    public function registra(array $visita, int $esito): void
    {
        if ($this->cartella === '') {
            return;
        }
        $visita += [
            'data' => date('Y-m-d'),
            'ora' => date('H:i:s'),
            'bot' => preg_match('/bot|crawl|spider|slurp|preview|curl|python/i', $_SERVER['HTTP_USER_AGENT'] ?? 'bot') ? 'si' : '',
            'esito' => (string) $esito,
            'ip' => $this->conIp ? self::maschera($_SERVER['REMOTE_ADDR'] ?? '') : '',
        ];
        if (!is_dir($this->cartella)) {
            @mkdir($this->cartella, 0750, true);
        }
        $file = $this->cartella . '/statistiche-' . date('Y-m') . '.csv';
        $nuovo = !is_file($file);
        $csv = @fopen($file, 'a');
        if ($csv === false) {
            error_log("[STATISTICHE] impossibile scrivere $file");
            return;
        }
        flock($csv, LOCK_EX);
        if ($nuovo) {
            fwrite($csv, "\u{FEFF}"); // serve a Excel per leggere bene gli accenti
            fputcsv($csv, self::COLONNE, ';', '"', '');
            $this->eliminaVecchie();
        }
        fputcsv($csv, array_map(fn($c) => self::cella($visita[$c] ?? ''), self::COLONNE), ';', '"', '');
        fclose($csv);
    }

    /** Excel eseguirebbe come formula un testo che inizia con questi caratteri. */
    private static function cella(string $testo): string
    {
        return preg_match('/^[=+\-@]/', $testo) ? "'$testo" : $testo;
    }

    /** 93.45.12.7 => 93.45.0.0; negli IPv6 restano le prime due parti. */
    private static function maschera(string $ip): string
    {
        $byte = @inet_pton($ip);
        if ($byte === false) {
            return '';
        }
        $tieni = strlen($byte) === 4 ? 2 : 4;
        return inet_ntop(str_pad(substr($byte, 0, $tieni), strlen($byte), "\0"));
    }

    private function eliminaVecchie(): void
    {
        $limite = date('Y-m', strtotime("first day of -$this->mesi month"));
        foreach (glob($this->cartella . '/statistiche-*.csv') as $file) {
            if (substr(basename($file, '.csv'), -7) < $limite) {
                @unlink($file);
            }
        }
    }
}
