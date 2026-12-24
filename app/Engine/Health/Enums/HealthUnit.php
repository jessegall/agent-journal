<?php

declare(strict_types=1);

namespace App\Engine\Health\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a measure of the journal's health counts in, and how its values are written.
 */
enum HealthUnit
{
    use ComparesSelf;
    case Seconds;
    case PerMinute;
    case PerHour;
    case Percent;
    case Bytes;
    case Count;

    /**
     * The bytes in a gigabyte.
     */
    private const int GIGABYTE = 1024 ** 3;

    /**
     * The value with its unit, such as 4.2 s or 23.1 GB.
     */
    public function write(float $value): string
    {
        return match ($this) {
            self::Seconds => self::writeSeconds($value),
            self::PerMinute => __('core.engine.health.unit.per_minute', ['count' => (int) round($value)]),
            self::PerHour => __('core.engine.health.unit.per_hour', ['count' => (int) round($value)]),
            self::Percent => __('core.engine.health.unit.percent', ['count' => (int) round($value)]),
            self::Bytes => __('core.engine.health.unit.gigabytes', ['count' => self::gigabytes($value)]),
            self::Count => (string) (int) round($value),
        };
    }

    /**
     * The value against the total it is a part of, such as 23.1 of 24 GB.
     */
    public function writeOf(float $value, float $total): string
    {
        if ($this->isNot(self::Bytes)) {
            return $this->write($value);
        }

        return __('core.engine.health.unit.gigabytes_of', [
            'count' => self::gigabytes($value),
            'total' => self::gigabytes($total),
        ]);
    }

    /**
     * A time in minutes from a minute on, and below ten seconds with one decimal.
     */
    private static function writeSeconds(float $seconds): string
    {
        if ($seconds >= 60) {
            return __('core.engine.health.unit.minutes', ['count' => (int) round($seconds / 60)]);
        }

        $decimals = $seconds < 10 ? 1 : 0;

        return __('core.engine.health.unit.seconds', ['count' => round($seconds, $decimals)]);
    }

    /**
     * The bytes in gigabytes, with one decimal unless they are whole.
     */
    private static function gigabytes(float $bytes): string
    {
        return (string) round($bytes / self::GIGABYTE, 1);
    }
}
