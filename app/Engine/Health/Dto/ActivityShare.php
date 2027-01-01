<?php

declare(strict_types=1);

namespace App\Engine\Health\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Health\Models\AgentActivity;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The command starts of one row in the last whole minute, with whose it is.
 */
final class ActivityShare extends JournalDto
{
    /**
     * @param  string  $actorId
     * @param  int  $starts
     * @param  Option<string>  $ownerId  none for the journal's own machine
     * @param  Option<string>  $machineId
     */
    public function __construct(
        public readonly string $actorId,
        public readonly int $starts,
        public readonly Option $ownerId = new None(),
        public readonly Option $machineId = new None(),
    ) {}

    public static function of(AgentActivity $row, int $minute): self
    {
        return new self($row->actor_id, $row->startsIn($minute), $row->owner_id, $row->machine_id);
    }
}
