<?php

declare(strict_types=1);

namespace App\Agents\Commands\WaitForSubagents;

use App\Agents\Data\SubagentResultData;
use App\Agents\Data\SubagentResultsData;
use App\Agents\Exceptions\SubagentMessageRefused;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\SubagentJob;
use App\Sessions\Contracts\CurrentSession;
use App\States\AgentStacks;
use App\States\Data\StackTarget;
use App\States\StartPayloads\SubagentWaitStart;
use App\States\StateBuilder;
use App\States\SubagentWaitState;

final readonly class WaitForSubagentsHandler implements CommandHandler
{
    public function __construct(
        private CurrentSession $session,
        private AgentStacks $stacks,
        private StateBuilder $states,
    ) {}

    /**
     * @throws SubagentMessageRefused when a job is not one the caller delegated
     */
    public function handle(WaitForSubagentsCommand $command): SubagentResultsData
    {
        $parentId = $command->dispatchedBy()->id;
        $results = [];
        $open = [];

        foreach (array_values(array_unique($command->jobIds)) as $jobId) {
            $job = SubagentJob::findWithId($jobId);

            if ($job->parent_agent_id !== $parentId) {
                throw SubagentMessageRefused::notYourJob($jobId);
            }

            $outcome = $job->outcome;

            $results[] = $outcome === null
                ? SubagentResultData::pending($job->id)
                : SubagentResultData::ended($job, $outcome);

            if ($outcome === null) {
                $open[] = $job->id;
            }
        }

        if ($open !== []) {
            $this->stacks->push(
                new StackTarget($parentId, $this->session->sessionId()),
                $this->states->makeAs(SubagentWaitState::class, new SubagentWaitStart($parentId, $open)),
            );
        }

        return SubagentResultsData::from(['results' => $results]);
    }
}
