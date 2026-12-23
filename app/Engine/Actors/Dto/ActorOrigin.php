<?php

declare(strict_types=1);

namespace App\Engine\Actors\Dto;

use App\Engine\Data\JournalDto;

/**
 * Where an actor of another journal comes from, and whether it is an agent there.
 */
final class ActorOrigin extends JournalDto
{
    public function __construct(
        public readonly string $journalName,
        public readonly bool $isAgent,
    ) {}
}
