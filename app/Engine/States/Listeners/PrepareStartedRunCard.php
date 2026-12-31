<?php

declare(strict_types=1);

namespace App\Engine\States\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;

/**
 * Writes the tool card of a run as the run starts, so its first tool finds one.
 */
final readonly class PrepareStartedRunCard
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Writes the card once the command that started the run has committed; a run without a token gets none.
     */
    public function handle(DriverRunStarted $started): void
    {
        if ($started->type->is(DriverRunType::Observed)) {
            return;
        }

        $this->commands->dispatchAfterCommit(new PushRootStatesCommand($started->actorId));
    }
}
