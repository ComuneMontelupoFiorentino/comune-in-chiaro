<?php
declare(strict_types=1);

/** Prepara i dati del template "calendario": filtri, mese da mostrare, risultati del giorno. */
final class Calendario
{
    private const MESI = ['', 'Gennaio', 'Febbraio', 'Marzo', 'Aprile', 'Maggio', 'Giugno',
        'Luglio', 'Agosto', 'Settembre', 'Ottobre', 'Novembre', 'Dicembre'];

    /** Trasforma {"giorni": {"2026-11-05": {"interventi": [...]}}} in un elenco di record con "data". */
    public static function record(array $json): array
    {
        $record = [];
        foreach ($json['giorni'] ?? [] as $data => $giorno) {
            foreach ($giorno['interventi'] ?? [] as $r) {
                $record[] = $r + ['data' => $data];
            }
        }
        return $record;
    }

    /** @param array<string, string> $scelte campo => valore scelto nei filtri */
    public static function prepara(array $record, array $scelte, string $mese, string $giorno): array
    {
        $trovati = self::filtra($record, $scelte);
        $perGiorno = [];
        foreach ($trovati as $r) {
            $perGiorno[$r['data']][] = $r;
        }
        ksort($perGiorno);

        $oggi = date('Y-m-d');
        $giorno = isset($perGiorno[$giorno]) ? $giorno : '';
        $mese = $giorno !== '' ? substr($giorno, 0, 7) : $mese;
        if (!preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $mese)) {
            // Senza filtri il mese corrente; con i filtri il primo mese con risultati
            $mese = substr($oggi, 0, 7);
            $mese = array_filter($scelte) ? self::meseConRisultati(array_keys($perGiorno), $mese) : $mese;
        }
        $mesi = [substr($oggi, 0, 7), $mese, ...array_map(fn($g) => substr($g, 0, 7), array_column($record, 'data'))];
        $primo = new DateTimeImmutable("$mese-01");
        $prima = $primo->modify('-1 month')->format('Y-m');
        $dopo = $primo->modify('+1 month')->format('Y-m');

        return [
            'totale' => count($trovati),
            'opzioni' => self::opzioni($record, $scelte),
            'giorno' => $giorno,
            'risultati' => $perGiorno[$giorno] ?? [],
            'mese' => $mese,
            'titolo' => self::MESI[(int) substr($mese, 5)] . ' ' . substr($mese, 0, 4),
            'precedente' => $prima >= min($mesi) ? $prima : null,
            'successivo' => $dopo <= max($mesi) ? $dopo : null,
            'settimane' => self::settimane($primo, $perGiorno, $oggi),
        ];
    }

    private static function filtra(array $record, array $scelte): array
    {
        return array_filter($record, function ($r) use ($scelte) {
            foreach ($scelte as $campo => $valore) {
                if ($valore !== '' && mb_strtoupper((string) ($r[$campo] ?? '')) !== mb_strtoupper($valore)) {
                    return false;
                }
            }
            return true;
        });
    }

    /** Per ogni filtro, solo i valori che danno risultati insieme agli altri filtri scelti. */
    private static function opzioni(array $record, array $scelte): array
    {
        $opzioni = [];
        foreach ($scelte as $campo => $valore) {
            $valori = array_column(self::filtra($record, [$campo => ''] + $scelte), $campo);
            $opzioni[$campo] = array_unique(array_filter($valori));
            sort($opzioni[$campo]);
        }
        return $opzioni;
    }

    /** Il mese corrente se ha risultati, altrimenti il prossimo che ne ha, altrimenti l'ultimo. */
    private static function meseConRisultati(array $giorni, string $corrente): string
    {
        $mesi = array_map(fn($g) => substr($g, 0, 7), $giorni);
        foreach ($mesi as $m) {
            if ($m >= $corrente) {
                return $m;
            }
        }
        return end($mesi) ?: $corrente;
    }

    private static function settimane(DateTimeImmutable $primo, array $perGiorno, string $oggi): array
    {
        $celle = array_fill(0, (int) $primo->format('N') - 1, null);
        for ($g = $primo; $g->format('m') === $primo->format('m'); $g = $g->modify('+1 day')) {
            $data = $g->format('Y-m-d');
            $celle[] = ['n' => (int) $g->format('j'), 'data' => $data, 'oggi' => $data === $oggi, 'quanti' => count($perGiorno[$data] ?? [])];
        }
        return array_map(fn($s) => array_pad($s, 7, null), array_chunk($celle, 7));
    }
}
