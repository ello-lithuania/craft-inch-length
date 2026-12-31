<?php

namespace ello\craftinchlength;

/**
 * Reads and writes lengths in millimetres and in fractions of an inch.
 */
class Length
{
    const MM_PER_INCH = 25.4;

    /**
     * Reads "35 mm", "3,5 cm", "1.2 m", "1 3/8 in", "1-3/8"", "13/32", "½"" or a plain number.
     *
     * @param string|int|float $text
     * @param string $unit unit of a value that has none: "mm", "cm", "m" or "in"
     * @return float|null millimetres, null when the text is not a length
     */
    public static function parse($text, $unit = 'mm')
    {
        $factors = ['mm' => 1.0, 'cm' => 10.0, 'm' => 1000.0, 'in' => self::MM_PER_INCH];
        if (!isset($factors[$unit])) {
            throw new \InvalidArgumentException("Unknown unit: $unit");
        }
        if (is_int($text) || is_float($text)) {
            return is_finite($text) && $text >= 0 ? $text * $factors[$unit] : null;
        }
        if (!is_string($text)) {
            return null;
        }

        $text = strtr(trim($text), [
            '¼' => ' 1/4', '½' => ' 1/2', '¾' => ' 3/4', '⅛' => ' 1/8', '⅜' => ' 3/8', '⅝' => ' 5/8', '⅞' => ' 7/8',
            '”' => '"', '″' => '"', "''" => '"', '⁄' => '/', "\u{a0}" => ' ', ',' => '.',
        ]);
        if (!preg_match('~^(.*?)\s*(mm|cm|m|inches|inch|in\.?|")?$~i', trim($text), $match)) {
            return null;
        }
        if (isset($match[2])) {
            $unit = strtolower($match[2]);
            $unit = isset($factors[$unit]) ? $unit : 'in';
        }

        if (preg_match('~^(?:\d+(?:\.\d+)?|\.\d+)$~', $match[1])) {
            return (float) $match[1] * $factors[$unit];
        }
        if (preg_match('~^(?:(\d+)(?:\s+|\s*-\s*))?(\d+)\s*/\s*(\d+)$~', $match[1], $parts) && (int) $parts[3] > 0) {
            return ((int) $parts[1] + (int) $parts[2] / (int) $parts[3]) * $factors[$unit];
        }

        return null;
    }

    /**
     * @param float $mm
     * @param int $denominator the smallest part, 64 means 1/64 inch
     * @return string the nearest fraction without a unit, for example "1 3/8"
     */
    public static function fraction($mm, $denominator = 64)
    {
        $steps = self::steps($mm, $denominator);
        $whole = intdiv($steps, $denominator);
        $rest = $steps % $denominator;
        if ($rest === 0) {
            return (string) $whole;
        }
        $divisor = $denominator;
        for ($a = $rest; $a !== 0;) {
            list($divisor, $a) = [$a, $divisor % $a];
        }
        $fraction = $rest / $divisor . '/' . $denominator / $divisor;

        return $whole === 0 ? $fraction : "$whole $fraction";
    }

    /**
     * @param float $mm
     * @param int $denominator
     * @return float millimetres by which the nearest fraction is larger than the length
     */
    public static function difference($mm, $denominator = 64)
    {
        return self::steps($mm, $denominator) * self::MM_PER_INCH / $denominator - $mm;
    }

    /**
     * @param float $mm
     * @param int $denominator
     * @return int
     */
    private static function steps($mm, $denominator)
    {
        if (!is_numeric($mm) || !is_finite((float) $mm) || $mm < 0) {
            throw new \InvalidArgumentException('The length must be zero or more');
        }
        if (!is_int($denominator) || $denominator < 1) {
            throw new \InvalidArgumentException('The denominator must be a whole number from 1');
        }

        return (int) round($mm / self::MM_PER_INCH * $denominator);
    }
}
