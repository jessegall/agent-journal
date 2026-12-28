<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use Domain\Core\Agents\Contracts\AgentPlace;

/**
 * The machine an agent moves to, from the verified snapshot of its work on the one it leaves.
 */
final class FromSnapshot extends JournalDto implements AgentPlace
{
    /**
     * @param  string  $reservationId  the work on the machine it leaves
     * @param  string  $sourceRunId
     * @param  string  $destinationId
     * @param  string  $commit
     * @param  int  $version  the version of its chat when the move was ready
     */
    public function __construct(
        public readonly string $reservationId,
        public readonly string $sourceRunId,
        public readonly string $destinationId,
        public readonly string $commit,
        public readonly int $version,
    ) {}
}
