<?php

declare(strict_types=1);

namespace Domain\Metrics\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;

/**
 * A moment written as a date and time with its offset, to the millisecond.
 */
final readonly class MetricMoment
{
    private const string WRITTEN = '/^(\d{4}-\d\d-\d\d)[T ](\d\d):(\d\d)(:\d\d(\.\d{1,3})?)?(Z|[+-](?:0\d|1[0-4]):?[0-5]\d)$/';

    /**
     * How a moment is stored, in UTC.
     */
    public const string STORED = 'Y-m-d H:i:s.vP';

    private const string SENT = 'Y-m-d\TH:i:sP';

    private const string SENT_WITH_MILLISECONDS = 'Y-m-d\TH:i:s.vP';

    /**
     * The moment the words write, in the offset they give; none for words that are no such date and time.
     *
     * @param  string  $words
     * @return Option<CarbonImmutable>
     */
    public static function written(string $words): Option
    {
        if (preg_match(self::WRITTEN, $words, $parts) !== 1) {
            return new None();
        }

        [$year, $month, $day] = array_map(intval(...), explode('-', $parts[1]));

        if (! checkdate($month, $day, $year) || (int) $parts[2] > 23 || (int) $parts[3] > 59) {
            return new None();
        }

        return new Some(CarbonImmutable::parse($words));
    }

    /**
     * A stored moment as it is sent out, in the offset it was given with.
     *
     * @param  CarbonImmutable  $at
     * @param  int  $offsetMinutes
     * @return string
     */
    public static function sent(CarbonImmutable $at, int $offsetMinutes): string
    {
        $local = $at->setTimezone(self::offsetOf($offsetMinutes));

        $format = $local->millisecond === 0 ? self::SENT : self::SENT_WITH_MILLISECONDS;

        return $local->format($format);
    }

    /**
     * An offset in minutes as it is written, such as +01:00.
     */
    public static function offsetOf(int $minutes): string
    {
        $sign = $minutes < 0 ? '-' : '+';

        return sprintf('%s%02d:%02d', $sign, intdiv(abs($minutes), 60), abs($minutes) % 60);
    }
}
