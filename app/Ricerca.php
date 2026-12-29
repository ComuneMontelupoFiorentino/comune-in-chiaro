<?php
declare(strict_types=1);

/** Ricerca dei servizi in home: ignora accenti e maiuscole, tollera piccoli errori. */
final class Ricerca
{
    /** Vero se ogni parola cercata si trova in titolo, descrizione o tag. */
    public static function trova(array $servizio, string $q): bool
    {
        $testo = self::semplifica(implode(' ', [$servizio['title'], $servizio['desc'], ...$servizio['tags'] ?? []]));
        foreach (self::parole($q) as $cercata) {
            $errori = strlen($cercata) <= 4 ? 1 : 2;
            $simili = array_filter(self::parole($testo), fn($p) => levenshtein($p, $cercata) <= $errori);
            if (!str_contains($testo, $cercata) && !$simili) {
                return false;
            }
        }
        return true;
    }

    /** Parole di almeno due lettere. */
    private static function parole(string $s): array
    {
        preg_match_all('/[a-z0-9]{2,}/', self::semplifica($s), $m);
        return $m[0];
    }

    private static function semplifica(string $s): string
    {
        return strtr(mb_strtolower($s), ['à' => 'a', 'è' => 'e', 'é' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u']);
    }
}
