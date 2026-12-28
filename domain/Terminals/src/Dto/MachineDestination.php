<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Resources\MachineResource;

/**
 * The machine chosen for a new agent, with the files it gets.
 */
final class MachineDestination extends JournalDto
{
    public function __construct(
        public readonly MachineResource $machine,
        public readonly ProjectContract $project,
        public readonly MachineCopyStart $copy,
        public readonly string $ownerId,
    ) {}
}
