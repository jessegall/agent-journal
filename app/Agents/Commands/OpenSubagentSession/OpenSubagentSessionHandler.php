<?php

declare(strict_types=1);

namespace App\Agents\Commands\OpenSubagentSession;

use App\Agents\Enums\SubagentOriginType;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Agents\Models\SubagentJob;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Models\Message;
use App\Sessions\AgentSessions;
use App\Sessions\Dtos\SubagentJobBinding;
use App\Sessions\Events\TurnWorkArrived;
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

        $originKey = SubagentOriginType::Brief->keyFor($job->id);
        $prompt = Message::resolveBody($job->brief_message_id);

        $this->events->dispatch(new TurnWorkArrived(
            $job->child_agent_id,
            $session->id,
            $originKey,
            $prompt,
        ));

        return $session->id;
    }

    private function open(SubagentJob $job): AgentSession
    {
        $policy = $job->admitted_policy;

        $agent = Agent::findWithId($job->child_agent_id)->get();

        return $this->sessions->start(
            $agent,
            $policy->driver,
            $policy->accountId,
            $policy->model,
            $policy->effort,
            new SubagentJobBinding($job->id, $job->issuing_session_id),
        );
    }
}
