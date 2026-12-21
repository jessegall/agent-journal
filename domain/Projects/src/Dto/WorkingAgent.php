<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderStateData;

/**
 * An agent that works in a project: its name, where it works, what goes on there and Review for the files it changed; an
 * agent on the user's machine has no state and no Review.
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
     */
    public function __construct(
        public readonly string $actorId,
        public readonly string $name,
        public readonly string $place,
        public readonly bool $isWriting = false,
        public readonly Option $state = new None(),
        public readonly Option $review = new None(),
    ) {}
}
