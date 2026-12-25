<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\BadgeData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderStateData;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * An agent that works in a project: its name, where it works, what goes on there, Review for the files it changed in a folder
 * of the journal, when it started when that is known, and the badge that marks it.
 */
final class WorkingAgent extends JournalDto
{
    /**
     * @param  string  $actorId
     * @param  string  $name
     * @param  string  $place
     * @param  bool  $isWriting
     * @param  Option<ReaderStateData>  $state
     * @param  Option<PageActionData>  $review
     * @param  Option<CarbonImmutable>  $startedAt
     * @param  Option<BadgeData>  $badge
     */
    public function __construct(
        #[Ulid]
        public readonly string $actorId,
        public readonly string $name,
        public readonly string $place,
        public readonly bool $isWriting = false,
        public readonly Option $state = new None(),
        public readonly Option $review = new None(),
        public readonly Option $startedAt = new None(),
        public readonly Option $badge = new None(),
    ) {}
}
