<?php

declare(strict_types=1);

namespace App\Agents\Commands\DeliverSubagentOutcome;

use App\Agents\AgentTexts;
use App\Agents\Data\AgentText;
use App\Agents\Enums\SubagentOriginType;
use App\Bus\Contracts\CommandHandler;
use App\Events\Sessions\TurnWorkArrived;
use App\Models\Agents\AgentSession;
use App\Models\Agents\SubagentJob;
use App\Models\Agents\SubagentOrigin;
use Illuminate\Contracts\Events\Dispatcher;

final readonly class DeliverSubagentOutcomeHandler implements CommandHandler
{
    public function __construct(private AgentTexts $texts, private Dispatcher $events) {}

    /**
     * Keeps the outcome's origin once and hands it to the issuing session while it runs; an origin already delivered,
     * or an open job, asks nothing.
     */
    public function handle(DeliverSubagentOutcomeCommand $command): void
    {
        if (! SubagentJob::isSettledWithId($command->jobId)) {
            return;
        }

        $job = SubagentJob::findLockedForUpdate($command->jobId);
        $key = SubagentOriginType::Outcome->keyFor($job->id);

        $origin = SubagentOrigin::findWithKey($key) ?? SubagentOrigin::create(
            $job,
            $key,
            SubagentOriginType::Outcome,
            $this->texts->render(AgentText::of('core.subagents.outcome_ready', ['job' => $job->id])),
            $job->issuing_session_id,
        );

        if ($origin->isDelivered() || ! AgentSession::isRunningWithId($job->issuing_session_id)) {
            return;
        }

        $this->events->dispatch(
            new TurnWorkArrived($job->parent_agent_id, $job->issuing_session_id, $key, $origin->prompt),
        );
    }
}
