<?php

declare(strict_types=1);

namespace App\Engine\Presence\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Records a sign of the agent whose turn starts, so it is online before its program's first hook.
 */
final readonly class RecordRunStartSign
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Records the sign of the run's agent when the journal starts its program itself, in the agent's container; an
     * agent on the user's machine signs once its own program and waiter run.
     */
    public function handle(DriverRunStarted $started): void
    {
        $runs = DriverRun::query()->whereKey($started->runId)->option();

        foreach ($runs->filter(self::worksInAgentContainer(...)) as $run) {
            $this->commands->dispatch(new RecordActorPresenceCommand($run->actor_id));
        }
    }

    /**
     * Whether the run's agent works in its container, where the journal starts its program.
     */
    private static function worksInAgentContainer(DriverRun $run): bool
    {
        return $run->driver::worksInAgentContainer();
    }
}
