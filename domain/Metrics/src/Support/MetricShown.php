<?php

declare(strict_types=1);

namespace Domain\Metrics\Support;

use Carbon\CarbonImmutable;

/**
 * How a number and its labels are written for a user to read.
 */
final readonly class MetricShown
{
    /**
     * A stored number with a comma before each group of three digits, without zeros after the last digit.
     */
    public static function number(string $stored): string
    {
        $text = str_contains($stored, '.') ? rtrim(rtrim($stored, '0'), '.') : $stored;
        [$whole, $fraction] = array_pad(explode('.', $text, 2), 2, '');
        $grouped = (string) preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole);

        if ($fraction === '') {
            return $grouped;
        }

        return "{$grouped}.{$fraction}";
    }

    /**
     * The labels on one line, such as "update 46 · with starts".
     *
     * @param  array<string, int|string>  $labels
     * @return string
     */
    public static function labels(array $labels): string
    {
        $written = [];

        foreach ($labels as $name => $value) {
            $written[] = is_int($value) ? "{$name} {$value}" : $value;
        }

        return implode(' · ', $written);
    }

    /**
     * The date of a moment, with the time when it is not midnight.
     */
    public static function moment(CarbonImmutable $at): string
    {
        $format = $at->format('Hi') === '0000' ? 'j M Y' : 'j M Y H:i';

        return $at->format($format);
    }
}
