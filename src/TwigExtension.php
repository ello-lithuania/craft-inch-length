<?php

namespace ello\craftinchlength;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class TwigExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('inchFraction', self::inchFraction(...)),
            new TwigFilter('toMillimetres', self::toMillimetres(...)),
        ];
    }

    /** {{ 34.925|inchFraction }} gives "1 3/8". */
    public static function inchFraction(mixed $length, int $denominator = 64): ?string
    {
        $mm = self::toMillimetres($length);

        return $mm === null ? null : Length::fraction($mm, $denominator);
    }

    /** {{ '1 3/8 in'|toMillimetres }} gives 34.925, text that is not a length gives null. */
    public static function toMillimetres(mixed $length, string $unit = 'mm'): ?float
    {
        return $length instanceof LengthValue ? $length->mm : Length::parse($length, $unit);
    }
}
