<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RemoveMachine;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Machines\Dto\MachineLogEntry;
use Domain\Machines\Enums\MachineLogType;
use Domain\Machines\Jobs\TellConnections;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineLogLine;
use Domain\Machines\Support\MachineRunEndings;
use Generator;

/**
 * Ends one connection or withdraws its unused line.
 */
#[Handles(RemoveMachineCommand::class)]
final readonly class RemoveMachineHandler extends CommandHandler
{
    public function __construct(private MachineRunEndings $runs) {}

    /**
     * Revokes the machine's run tokens along with its own key.
     *
     * @param  Machine  $machine
     * @return Generator<int, EndDriverRunCommand|TellConnections, mixed, void>
     */
    public function handle(Machine $machine): Generator
    {
        yield from $this->runs->of($machine->id);

        $isUnclean = $machine->isLeftBehind();

        $machine->remove();

        $type = $isUnclean ? MachineLogType::RemovedUnclean : MachineLogType::Removed;

        MachineLogLine::createOrRepeat(new MachineLogEntry(
            $machine->actor_id,
            $type,
            new Some($machine->id),
            name: $machine->name->map(static fn (string $name): string => $name),
        ));

        yield new TellConnections();
    }
}
