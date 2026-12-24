<?php

declare(strict_types=1);

namespace App\Engine\Actors\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;

/**
 * Where an actor of another journal comes from, whether it is an agent there, and the one record it may take part in.
 */
final class ActorOrigin extends JournalDto
{
    /**
     * @param  string  $journalName
     * @param  bool  $isAgent
     * @param  Option<RecordReference>  $place  none once that record is gone
     */
    public function __construct(
        public readonly string $journalName,
        public readonly bool $isAgent,
        public readonly Option $place = new None(),
    ) {}
}
