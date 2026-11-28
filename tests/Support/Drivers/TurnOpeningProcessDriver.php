<?php

declare(strict_types=1);

namespace Tests\Support\Drivers;

use App\Agents\Drivers\Commands\OpenHeadlessTurn\OpenHeadlessTurnCommand;
use App\Agents\Drivers\Contracts\ProcessDriver;
use App\Hosts\Commands\SignalHostProcess\SignalHostProcessCommand;
use App\Models\Agents\AgentRuntime;
use App\Models\Hosts\HostInstruction;
use App\Models\Hosts\HostProcess;
use App\Support\Command;
use App\Values\ClaimedRequest;
use App\Values\DriverActions;
use App\Values\FeedEntry;
use App\Values\HostInstructionSource;

/**
 * A driver that, on output, opens the next turn of the test's one runtime and then signals SIGUSR1, as a headless
 * turn's end opens the next one, so a test sees whether the worker went on after the open.
 */
final readonly class TurnOpeningProcessDriver implements ProcessDriver
{
    public function __construct(private HostProcess $process, private int $generation) {}

    public function resume(array $inFlight, array $ordered): DriverActions
    {
        return DriverActions::none();
    }

    public function onOutput(FeedEntry $entry): DriverActions
    {
        $runtime = AgentRuntime::query()->sole();
        $source = HostInstructionSource::forWorker($this->generation);

        return DriverActions::of(
            new OpenHeadlessTurnCommand($runtime->id),
            new SignalHostProcessCommand($this->process->id, 'SIGUSR1', $source),
        );
    }

    public function onRequest(ClaimedRequest $request): DriverActions
    {
        return DriverActions::none();
    }

    public function onAnswer(HostInstruction $instruction): DriverActions
    {
        return DriverActions::none();
    }

    public function onAnswered(Command $command, mixed $answer): DriverActions
    {
        return DriverActions::none();
    }

    public function onExit(): DriverActions
    {
        return DriverActions::none();
    }
}
