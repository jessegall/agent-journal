<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use Domain\Core\Agents\Contracts\PlaceOnUsersMachine;

/**
 * A folder a project is linked to on a machine of a user, where a program of that machine gives the agent its first run.
 */
final class InLinkedFolder extends JournalDto implements PlaceOnUsersMachine
{
    /**
     * @param  string  $project
     * @param  string  $machine  the digest of the mark of the machine
     * @param  string  $folder  the folder on that machine the user picked
     */
    public function __construct(
        public readonly string $project,
        public readonly string $machine,
        public readonly string $folder,
    ) {}
}
