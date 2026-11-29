<?php

declare(strict_types=1);

namespace App\Agents\Commands\NotifyRunning;

use App\Agents\Drivers\Enums\DriverType;
use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Events\Sessions\SessionStateChanged;
use App\Models\Agents\AgentRuntime;
use App\Models\Agents\AgentSession;
use App\Models\Drivers\DriverSwitch;
use App\Models\Sessions\SessionProcess;
use App\Models\Sessions\SessionRequest;
use Generator;

final readonly class NotifyRunningHandler implements CommandHandler
{
    /**
     * @return Generator<int, AfterCommit, null, void>
     */
    public function handle(NotifyRunningCommand $command): Generator
    {
        $start = SessionProcess::findClaimedBy($command->hostId, $command->startKey);

        // Only this report moving the start to running confirms its switch and keeps its driver type; a delayed one after
        // the start ended or was superseded confirms nothing and leaves the agent's saved driver type as it was.
        if (! $start->recordRunning($command->executionId)) {
            return;
        }

        yield new AfterCommit(new SessionStateChanged($start->session_id));
        $startingSwitch = DriverSwitch::findStartingOf($start->session_id);

        if ($startingSwitch !== null) {
            $startingSwitch->confirm();
        }

        $saved = $this->keptDriverType($start->session_id);

        if ($saved !== null) {
            AgentSession::query()->withAgent()->findOrFail($start->session_id)->agent->preferDriverType($saved);
        }
    }

    /**
     * The driver type the start of this session asked to keep for its agent: its runtime's when it opened one, else its
     * start record's; none when it asked nothing.
     */
    private function keptDriverType(string $sessionId): DriverType|null
    {
        $runtime = AgentRuntime::findForSession($sessionId);

        if ($runtime !== null && $runtime->remember) {
            return $runtime->driver_type;
        }

        return SessionRequest::resolveSavedDriverTypeOf($sessionId);
    }
}
