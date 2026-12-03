<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartSubagent;

use App\Agents\Resources\StartedSubagentData;
use App\Agents\Exceptions\SubagentStartRefused;
use App\Agents\Jobs\OpenSubagentSession;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Agents\SubagentAdmissionService;
use App\Bus\Contracts\CommandHandler;
use App\Sessions\Contracts\CurrentSession;
use App\States\AgentStacks;
use App\States\Data\StackTarget;
use App\States\StartPayloads\SubagentStart;
use App\States\StateBuilder;
use App\States\SubagentState;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class StartSubagentHandler implements CommandHandler
{
    public function __construct(
        private SubagentAdmissionService $admission,
        private CurrentSession $session,
        private AgentStacks $stacks,
        private StateBuilder $states,
        private Dispatcher $jobs,
    ) {}

    /**
     * Admits the job and puts the parent's wait on it on the issuing session's stack in the same transaction, so a full
     * stack takes the whole start back; the child's session starts once it
     * commits.
     *
     * @throws SubagentStartRefused
     */
    public function handle(StartSubagentCommand $command): StartedSubagentData
    {
        $parent = Agent::findWithId($command->dispatchedBy()->id)->get();
        $issuing = AgentSession::findLockedForUpdate($this->session->sessionId());
        $job = $this->admission->admit($parent, $issuing, $command);

        $target = new StackTarget($parent->id, $issuing->id);
        $state = $this->states->makeAs(SubagentState::class, new SubagentStart($job->id, $parent->id));

        $this->stacks->push(
            $target,
            $state,
        );

        $this->jobs->dispatch(new OpenSubagentSession($job->id));

        return StartedSubagentData::fromJob($job);
    }
}
