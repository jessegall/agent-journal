<?php

declare(strict_types=1);

namespace App\Agents\Commands\WaitForSubagents;

use App\Agents\Data\SubagentResultData;
use App\Agents\Data\SubagentResultsData;
use App\Agents\Enums\SubagentOutcomeType;
use App\Agents\Exceptions\SubagentMessageRefused;
use App\Agents\Models\SubagentJob;
use App\Bus\Contracts\CommandHandler;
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

            $results[] = $this->resultOf($outcome, $job);

            if ($outcome === null) {
                $open[] = $job->id;
            }
        }

        if ($open !== []) {
            $target = new StackTarget($parentId, $this->session->sessionId());
            $state = $this->states->makeAs(SubagentWaitState::class, new SubagentWaitStart($parentId, $open));

            $this->stacks->push(
                $target,
                $state,
            );
        }

        return SubagentResultsData::from(['results' => $results]);
    }

    private function resultOf(SubagentOutcomeType|null $outcome, SubagentJob $job): SubagentResultData
    {
        if ($outcome === null) {
            return SubagentResultData::pending($job->id);
        }

        return SubagentResultData::ended($job, $outcome);
    }
}
