<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Domain\Machines\Contracts\MachineContract;

/**
 * The machine checked for an agent that moves there, and the program it runs.
 */
final class MachineMove extends JournalDto
{
    public function __construct(
        public readonly MachineContract $machine,
        public readonly AccountProvider $provider,
        public readonly FromSnapshot $place,
    ) {}
}
