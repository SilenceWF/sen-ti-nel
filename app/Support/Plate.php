<?php

namespace App\Support;

/** One spelling per number plate, however it was typed. */
class Plate
{
    /** Greek capitals that look like Latin ones. Greek plates use only these, so both keyboards give one key. */
    private const LOOKALIKE = ['Α' => 'A', 'Β' => 'B', 'Ε' => 'E', 'Ζ' => 'Z', 'Η' => 'H', 'Ι' => 'I', 'Κ' => 'K', 'Μ' => 'M', 'Ν' => 'N', 'Ο' => 'O', 'Ρ' => 'P', 'Τ' => 'T', 'Υ' => 'Y', 'Χ' => 'X'];

    /** As shown: capitals without accents, single spaces. */
    public static function clean(?string $plate): string
    {
        return mb_substr(upper(trim((string) preg_replace('/\s+/u', ' ', (string) $plate))), 0, 40);
    }

    /** As compared: letters and digits only, look-alikes made Latin. "ΝΗΚ-1234" and "nhk 1234" are equal. */
    public static function key(?string $plate): string
    {
        return strtr((string) preg_replace('/[^\p{L}\p{N}]+/u', '', self::clean($plate)), self::LOOKALIKE);
    }
}
