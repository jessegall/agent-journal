<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;

/**
 * Hands over the interrupt of a turn the user stopped, which the waiter beside the driver delivers whatever the driver is
 * doing.
 */
final readonly class TurnInterrupts
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Takes the interrupt that waits for the run's own turn, once; false when none does.
     */
    public function takeFor(DriverRun $run): bool
    {
        if (! $run->is_stop_requested) {
            return false;
        }

        $call = HookCall::ofHookType(HookType::InterruptRequested)->fromRun($run->id);
        $reply = $this->commands->dispatch(new ListenHookCommand($run->actor_id, $call));

        return $reply->decision->is(HookDecision::Stop);
    }
}
