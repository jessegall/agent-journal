<?php

declare(strict_types=1);

namespace App\Engine\Bus\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;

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
     * @param  Option<ChainData>  $chain  none when a person started it
     * @param  Option<string>  $subject  the record that changed, when the place is a different record
     */
    public function __construct(
        public readonly string $key,
        public readonly string $place,
        #[Ulid]
        public readonly string $actorId,
        public readonly CarbonImmutable $happenedAt,
        public readonly string $text,
        public readonly Option $chain = new None(),
        public readonly Option $subject = new None(),
    ) {}
}
