<?php

declare(strict_types=1);

namespace Tests\Fixtures\ApiCommands;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\CommandBus;

/**
 * An API that hands out commands in every way there is, and one write that does its own work.
 */
final readonly class LampsApi
{
    public function __construct(private CommandBus $commands) {}

    public function lightLampCommand(string $lampId): LightLampCommand
    {
        return $this->commandOf($lampId);
    }

    public function dimLampCommand(string $lampId): LightLampCommand|null
    {
        return $lampId === '' ? null : $this->commandOf($lampId);
    }

    /**
     * @return list<LightLampCommand>
     */
    public function lampCommands(string $lampId): array
    {
        return [
            $this->commandOf($lampId),
        ];
    }

    public function lampBatch(AtomicCommandBatch $batch): AtomicCommandBatch
    {
        return $batch;
    }

    public function light(string $lampId): Lamp
    {
        return $this->commands->dispatch($this->commandOf($lampId));
    }

    private function commandOf(string $lampId): LightLampCommand
    {
        return new LightLampCommand($lampId);
    }
}
