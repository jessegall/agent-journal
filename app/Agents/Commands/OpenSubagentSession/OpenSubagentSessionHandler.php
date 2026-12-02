<?php

declare(strict_types=1);

namespace App\Agents\Commands\OpenSubagentSession;

use App\Agents\Enums\SubagentOriginType;
use App\Bus\Contracts\CommandHandler;
use App\Events\Sessions\TurnWorkArrived;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Agents\SubagentJob;
use App\Models\Messages\Message;
use App\Sessions\AgentSessions;
use App\Sessions\Values\SubagentJobBinding;
use Illuminate\Contracts\Events\Dispatcher;

final readonly class OpenSubagentSessionHandler implements CommandHandler
{
    public function __construct(private AgentSessions $sessions, private Dispatcher $events) {}

    /**
     * Opens the child's session with the job's admitted driver, account, model and effort, once, and hands the brief
     * to its turns under the job's own origin, so a repeat of the brief is answered once.
     */
    public function handle(OpenSubagentSessionCommand $command): string
    {
        $job = SubagentJob::findOpen($command->jobId);
        $session = AgentSession::findLiveOfJob($job->id) ?? $this->open($job);
        $job->markSessionOpened();

        $this->events->dispatch(new TurnWorkArrived(
            $job->child_agent_id,
            $session->id,
            SubagentOriginType::Brief->keyFor($job->id),
            Message::resolveBody($job->brief_message_id),
        ));

        return $session->id;
    }

    private function open(SubagentJob $job): AgentSession
    {
        $policy = $job->admitted_policy;

        return $this->sessions->start(
            Agent::findWithId($job->child_agent_id)->get(),
            $policy->driver,
            $policy->accountId,
            $policy->model,
            $policy->effort,
            new SubagentJobBinding($job->id, $job->issuing_session_id),
        );
    }
}
