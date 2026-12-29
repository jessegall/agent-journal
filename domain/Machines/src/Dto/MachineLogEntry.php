<?php

declare(strict_types=1);

namespace Domain\Machines\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Machines\Enums\MachineLogType;

/**
 * One log entry of a machine: whose it is, what happened and from where. Never a key or a code.
 */
final class MachineLogEntry extends JournalDto
{
    /**
     * @param  string  $actorId
     * @param  MachineLogType  $type
     * @param  Option<string>  $machineId  none for a line that never got a machine
     * @param  Option<string>  $door
     * @param  Option<string>  $caller
     * @param  Option<string>  $name  only of a removed machine, which has no record to name it
     */
    public function __construct(
        public readonly string $actorId,
        public readonly MachineLogType $type,
        public readonly Option $machineId = new None(),
        public readonly Option $door = new None(),
        public readonly Option $caller = new None(),
        public readonly Option $name = new None(),
    ) {}

    /**
     * The same for every entry that says the same of the same machine.
     */
    public function fingerprint(): string
    {
        $said = [
            $this->actorId,
            $this->type->value,
            [...$this->machineId],
            [...$this->door],
            [...$this->caller],
        ];

        return hash('sha256', json_encode($said, JSON_THROW_ON_ERROR));
    }
}
