<?php

namespace ello\craftinchlength;

/**
 * A length as templates see it: {{ entry.width.mm }}, {{ entry.width.fraction }}.
 */
final class LengthValue implements \Stringable, \JsonSerializable
{
    public function __construct(
        public readonly float $mm,
        public readonly int $denominator = 64,
        public readonly string $display = 'both',
    ) {
        if (!is_finite($mm) || $mm < 0) {
            throw new \InvalidArgumentException('The length must be zero or more');
        }
    }

    public function getInches(): float
    {
        return $this->mm / Length::MM_PER_INCH;
    }

    /** The nearest fraction of an inch, for example "1 3/8". */
    public function getFraction(?int $denominator = null): string
    {
        return Length::fraction($this->mm, $denominator ?? $this->denominator);
    }

    /** Whether the fraction is the length itself and not the nearest one. */
    public function getIsExact(?int $denominator = null): bool
    {
        return abs(Length::difference($this->mm, $denominator ?? $this->denominator)) < 0.0005;
    }

    /** The text of the input. It gives back the same length when it is read again. */
    public function toInput(string $unit): string
    {
        return match ($unit) {
            'in' => $this->getIsExact() ? $this->getFraction() . ' in' : self::number($this->mm, 6) . ' mm',
            'cm' => self::number($this->mm / 10, 7) . ' cm',
            'm' => self::number($this->mm / 1000, 9) . ' m',
            default => self::number($this->mm, 6) . ' mm',
        };
    }

    public function __toString(): string
    {
        $mm = self::number($this->mm, 3) . ' mm';
        $inches = ($this->getIsExact() ? '' : '≈ ') . $this->getFraction() . ' in';

        return match ($this->display) {
            'mm' => $mm,
            'in' => $inches,
            default => "$mm ($inches)",
        };
    }

    public function jsonSerialize(): float
    {
        return $this->mm;
    }

    private static function number(float $number, int $decimals): string
    {
        $text = number_format($number, $decimals, '.', '');

        return rtrim(rtrim($text, '0'), '.');
    }
}
