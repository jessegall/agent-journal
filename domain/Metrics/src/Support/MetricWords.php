<?php

declare(strict_types=1);

namespace Domain\Metrics\Support;

/**
 * Which words a name, a unit or a label may hold: simple words, never an address or a secret.
 */
final readonly class MetricWords
{
    public const int NAME_LIMIT = 80;

    public const int UNIT_LIMIT = 20;

    public const int LABEL_NAME_LIMIT = 24;

    public const int LABEL_VALUE_LIMIT = 40;

    private const string NAME = '/^[\p{L}\p{N}][\p{L}\p{N} ._+\-%()]*$/u';

    private const string UNIT = '/^[\p{L}\p{N} ._+\-%()°µ\/]+$/u';

    private const string LABEL_NAME = '/^[\p{L}\p{N}][\p{L}\p{N} _\-]*$/u';

    /**
     * Whether the words can name a metric.
     */
    public static function isName(string $words): bool
    {
        return self::fits($words, self::NAME, self::NAME_LIMIT);
    }

    /**
     * Whether the words can be a unit.
     */
    public static function isUnit(string $words): bool
    {
        return self::fits($words, self::UNIT, self::UNIT_LIMIT);
    }

    /**
     * Whether the words can name a label.
     */
    public static function isLabelName(string $words): bool
    {
        return self::fits($words, self::LABEL_NAME, self::LABEL_NAME_LIMIT);
    }

    /**
     * Whether the words can be the value of a label.
     */
    public static function isLabelValue(string $words): bool
    {
        return self::fits($words, self::NAME, self::LABEL_VALUE_LIMIT);
    }

    /**
     * @param  string  $words
     * @param  string  $pattern
     * @param  int  $limit
     * @return bool
     */
    private static function fits(string $words, string $pattern, int $limit): bool
    {
        return mb_strlen($words) <= $limit
            && preg_match($pattern, $words) === 1
            && ! str_contains(mb_strtolower($words), 'www.');
    }
}
