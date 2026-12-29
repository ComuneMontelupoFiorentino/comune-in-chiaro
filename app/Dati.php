<?php
declare(strict_types=1);

/**
 * Scarica i dataset e li tiene in cache.
 * Con "key" in services.json: una riga per record (CHIAVE<tab>JSON), per trovare
 * subito un oggetto. Senza "key": il file JSON cosi' com'e'.
 * Se il portale non risponde si continua a usare l'ultima copia scaricata.
 */
final class Dati
{
    // Secondi prima di riprovare un dataset fallito: con o senza una copia precedente.
    private const PAUSA_CON_COPIA = 600;
    private const PAUSA_SENZA_COPIA = 60;

    /** @param int $scadenza le copie scaricate prima di questo momento vanno rinnovate */
    public function __construct(private string $cartella, private int $scadenza) {}

    /** Riscarica i dataset scaduti, insieme. Da chiamare prima di leggerli. */
    public function aggiorna(array $datasets, bool $riprova = true): void
    {
        $multi = curl_multi_init();
        curl_multi_setopt($multi, CURLMOPT_MAX_HOST_CONNECTIONS, 2); // non sovraccaricare il portale
        $attivi = [];
        foreach ($datasets as $ds) {
            $file = $this->file($ds);
            $pausa = is_file($file) ? self::PAUSA_CON_COPIA : self::PAUSA_SENZA_COPIA;
            if ((is_file($file) && filemtime($file) >= $this->scadenza) || $this->eta("$file.err") < $pausa) {
                continue;
            }
            $ch = curl_init($ds['fetch']);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5,
                CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 30, CURLOPT_ENCODING => '',
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            ]);
            curl_multi_add_handle($multi, $ch);
            $attivi[] = [$ch, $file, $ds];
        }
        do {
            curl_multi_exec($multi, $inCorso);
            if ($inCorso) {
                curl_multi_select($multi, 0.5);
            }
        } while ($inCorso);

        $falliti = [];
        foreach ($attivi as [$ch, $file, $ds]) {
            $stato = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            if ($stato >= 500 && $riprova) { // errore temporaneo del portale
                $falliti[] = $ds;
                continue;
            }
            $testo = $stato === 200 ? self::prepara((string) curl_multi_getcontent($ch), $ds['key'] ?? null) : null;
            if ($testo === null) {
                error_log("[DATI] {$ds['alias']} non disponibile (HTTP $stato) " . curl_error($ch));
                touch("$file.err");
                continue;
            }
            $tmp = $file . '.' . bin2hex(random_bytes(4)); // scrittura atomica
            file_put_contents($tmp, $testo);
            rename($tmp, $file);
        }
        if ($falliti) {
            sleep(1);
            $this->aggiorna($falliti, false);
        }
    }

    /** Testo da salvare in cache, o null se il contenuto non e' valido. */
    private static function prepara(string $json, ?string $chiave): ?string
    {
        $dati = json_decode($json, true);
        if ($chiave === null || !is_array($dati)) {
            return is_array($dati) ? $json : null;
        }
        $record = isset($dati['features']) ? array_column($dati['features'], 'properties') : $dati;
        if (!array_is_list($record)) {
            return null;
        }
        return implode('', array_map(
            fn($r) => self::norm($r[$chiave] ?? '') . "\t" . json_encode($r, JSON_UNESCAPED_UNICODE) . "\n",
            $record
        ));
    }

    /** Contenuto di un dataset senza "key"; null = non disponibile. */
    public function json(array $ds): ?array
    {
        $file = $this->file($ds);
        return is_file($file) ? json_decode(file_get_contents($file), true) : null;
    }

    /** Record di un dataset con "key" che hanno quel codice; null = non disponibile. */
    public function righe(array $ds, string $id): ?array
    {
        $trovate = $this->righePerCodice($ds, [$id]);
        return $trovate === null ? null : $trovate[$id];
    }

    /** Come righe(), ma per piu' codici con una sola lettura: codice => record. */
    public function righePerCodice(array $ds, array $codici): ?array
    {
        $file = $this->file($ds);
        if (!is_file($file)) {
            return null;
        }
        $perChiave = array_fill_keys(array_map(self::norm(...), $codici), []);
        foreach (new SplFileObject($file) as $riga) {
            [$chiave, $json] = explode("\t", $riga, 2) + ['', ''];
            if (isset($perChiave[$chiave])) {
                $perChiave[$chiave][] = json_decode($json, true);
            }
        }
        $trovate = [];
        foreach ($codici as $codice) {
            $trovate[$codice] = $perChiave[self::norm($codice)];
        }
        return $trovate;
    }

    /** Percorso della copia in cache. */
    public function file(array $ds): string
    {
        return "$this->cartella/{$ds['alias']}-" . substr(md5($ds['fetch'] . ($ds['key'] ?? '')), 0, 8) . '.txt';
    }

    private function eta(string $file): int
    {
        clearstatcache(true, $file);
        return is_file($file) ? time() - filemtime($file) : PHP_INT_MAX;
    }

    private static function norm(mixed $v): string
    {
        return mb_strtoupper(trim(preg_replace('/\s+/', ' ', (string) $v)));
    }
}
