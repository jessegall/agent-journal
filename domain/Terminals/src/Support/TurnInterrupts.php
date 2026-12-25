<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;

/**
 * Hands over the interrupt of a turn the user stopped, which the waiter beside the driver delivers whatever the driver
 * is doing.
 */
final readonly class TurnInterrupts
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Takes the interrupt that waits for the run's own turn, once; false when none does.
     */
    public function takeFor(DriverRunContract $run): bool
    {
        if (! $run->isStopRequested) {
            return false;
        }

        $call = HookCall::ofHookType(HookType::InterruptRequested)->fromRun($run->id);

        return $this->commands->dispatch(new ListenHookCommand($run->actorId, $call))->decision->is(HookDecision::Stop);
    }
}
