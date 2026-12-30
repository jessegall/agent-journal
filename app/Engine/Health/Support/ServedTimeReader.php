<?php

declare(strict_types=1);

namespace App\Engine\Health\Support;

use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\ServedTime;
use App\Engine\Health\Enums\HealthUnit;
use App\Engine\Options\Some;
use App\Engine\RequestLog\Enums\ServedRequestType;
use App\Engine\RequestLog\Models\RequestLogEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Reads how long requests took lately from the request log, so measuring them costs no request anything.
 */
#[ReadsWholeTable(
    'the request log is pruned to a set number of rows, and an index would be written at every request',
    ['request_log_entries'],
)]
final readonly class ServedTimeReader
{
    /**
     * The minutes of requests a reading looks at.
     */
    private const int MINUTES = 5;

    /**
     * The fewest requests that say something of how fast the journal is.
     */
    private const int REQUEST_MINIMUM = 5;

    /**
     * How many addresses a reading names.
     */
    private const int NAMED_LIMIT = 3;

    /**
     * What stands in an address in place of an id or a number.
     */
    private const string ID_PATTERN = '#/(?:[0-9a-hjkmnp-tv-z]{26}|\d+)(?=/|$)#i';

    /**
     * The times of the requests of the type, those to an address with the start alone.
     */
    public function read(ServedRequestType $type, string $start = '/'): ServedTime
    {
        $entries = RequestLogEntry::query()
            ->servedSince(CarbonImmutable::now()->subMinutes(self::MINUTES))
            ->ofType($type)
            ->toPathsUnder($start)
            ->withTimesOnly()
            ->inParts()
            ->collect();

        return self::timesOf($entries);
    }

    /**
     * The middle time of the requests and the addresses that took longest; zero while there are too few of them.
     *
     * @param  Collection<int, RequestLogEntry>  $entries
     * @return ServedTime
     */
    private static function timesOf(Collection $entries): ServedTime
    {
        if ($entries->count() < self::REQUEST_MINIMUM) {
            return new ServedTime(0, []);
        }

        $slowest = $entries->groupBy(self::addressOf(...))
            ->sortByDesc(static fn (Collection $served): float => (float) $served->median('duration_ms'))
            ->take(self::NAMED_LIMIT)
            ->map(self::causeOf(...))
            ->values()
            ->all();

        return new ServedTime((float) $entries->median('duration_ms') / 1000, $slowest);
    }

    /**
     * The path of the request, the same for every record it is of.
     */
    private static function addressOf(RequestLogEntry $entry): string
    {
        return (string) preg_replace(self::ID_PATTERN, '/…', $entry->path);
    }

    /**
     * The address with its middle time, its slowest and how often it was called.
     *
     * @param  Collection<int, RequestLogEntry>  $served
     * @param  string  $address
     * @return HealthCauseData
     */
    private static function causeOf(Collection $served, string $address): HealthCauseData
    {
        $median = (float) $served->median('duration_ms') / 1000;
        $slowest = (float) $served->max('duration_ms') / 1000;

        return HealthCauseData::of($address, HealthUnit::Seconds->write($median), [
            __('core.engine.health.fact.slowest') => HealthUnit::Seconds->write($slowest),
            __('core.engine.health.fact.times') => (string) $served->count(),
        ], new Some(route('settings.request-log')));
    }
}
