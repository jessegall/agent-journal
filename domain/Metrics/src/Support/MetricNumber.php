<?php

declare(strict_types=1);

namespace Domain\Metrics\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A number a metric keeps exactly: at most 15 significant digits, of which at most six stand behind the point.
 */
final readonly class MetricNumber
{
    private const int DECIMALS = 6;

    private const int DIGIT_LIMIT = 15;

    /**
     * The number written the one way it is stored; none for a number that cannot be kept exactly.
     *
     * @param  mixed  $given  a number, or a text that writes one
     * @return Option<string>
     */
    public static function written(mixed $given): Option
    {
        if (is_string($given) && preg_match('/^\s*-?\d+(\.\d+)?\s*$/', $given) === 1) {
            $given = (float) $given;
        }

        if (! is_int($given) && ! is_float($given)) {
            return new None();
        }

        if (! is_finite((float) $given)) {
            return new None();
        }

        $text = sprintf('%.'.self::DECIMALS.'F', $given);

        if ((float) $text !== (float) $given) {
            return new None();
        }

        $text = rtrim(rtrim($text, '0'), '.');
        $digits = ltrim(str_replace(['-', '.'], '', $text), '0');

        if (strlen($digits) > self::DIGIT_LIMIT) {
            return new None();
        }

        $written = $text === '-0' ? '0' : $text;

        return new Some($written);
    }

    /**
     * A stored number as it is sent out: whole without a point, else with the digits it has.
     */
    public static function sent(string $stored): int|float
    {
        $text = str_contains($stored, '.') ? rtrim(rtrim($stored, '0'), '.') : $stored;

        if (str_contains($text, '.')) {
            return (float) $text;
        }

        return (int) $text;
    }
}
