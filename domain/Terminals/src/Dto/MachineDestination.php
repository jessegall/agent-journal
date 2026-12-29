<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Machines\Contracts\MachineContract;

/**
 * The machine chosen for a new agent, with the files it gets.
 */
final class MachineDestination extends JournalDto
{
    public function __construct(
        public readonly MachineContract $machine,
        public readonly ProjectContract $project,
        public readonly MachineCopyStart $copy,
        public readonly string $ownerId,
    ) {}
}
