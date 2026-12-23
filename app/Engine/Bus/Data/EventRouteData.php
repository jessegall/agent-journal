<?php

declare(strict_types=1);

namespace App\Engine\Bus\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;

/**
 * An event in one record, as others may read it: who caused it, when, in which words and what led to it.
 */
final class EventRouteData extends JournalData
{
    /**
     * @param  string  $key  the one key it has, such as message:01J..., the same however often it is read
     * @param  string  $place  the record it happened in, such as inbox:01J...
     * @param  string  $actorId
     * @param  CarbonImmutable  $happenedAt
     * @param  string  $text
     * @param  Option<CauseData>  $cause  none when a person started it
     */
    public function __construct(
        public readonly string $key,
        public readonly string $place,
        public readonly string $actorId,
        public readonly CarbonImmutable $happenedAt,
        public readonly string $text,
        public readonly Option $cause = new None(),
    ) {}
}
