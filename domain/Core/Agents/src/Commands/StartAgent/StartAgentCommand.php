<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StartAgent;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Drivers\Subagents\NativeSubagentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Contracts\AgentSetup;
use Domain\Core\Agents\Data\NewAgentData;
use Domain\Core\Agents\Data\ResumeAgentData;
use Domain\Core\Agents\Dto\ObservedInRun;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\Agent;

/**
 * Gives an agent a place to run: a new one with a conversation, or one that goes on. The start driver of the place says
 * how.
 *
 * @extends AgentCommand<StartedAgent>
 */
#[Atomic]
#[InternalCommand]
final readonly class StartAgentCommand extends AgentCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * The agent that goes on; none for a new one.
     *
     * @var Option<string>
     */
    #[Target(Agent::class, mustBeFound: true)]
    public Option $agentId;

    /**
     * The agent whose program started this one; none for a start by the journal.
     *
     * @var Option<string>
     */
    #[Target(Agent::class, mustBeFound: true)]
    public Option $hostId;

    /**
     * @param  AgentPlace  $place
     * @param  NewAgentData|ResumeAgentData|NativeSubagentData  $data
     * @param  list<AgentChoice>  $otherwise  what a new agent may start on instead, without usage left
     * @param  Option<AgentSetup>  $setup  only for a new agent
     */
    public function __construct(
        public AgentPlace $place,
        public NewAgentData|ResumeAgentData|NativeSubagentData $data,
        public array $otherwise = [],
        public Option $setup = new None(),
    ) {
        if (! $data instanceof NewAgentData && $setup->isDefined()) {
            throw AgentRefused::startChanged();
        }

        $this->agentId = $this->resumedAgentId($data);
        $this->hostId = $this->observedHostId($place);
    }

    /**
     * The agent that is resumed, when one is.
     *
     * @param  NewAgentData|ResumeAgentData|NativeSubagentData  $data
     * @return Option<string>
     */
    private function resumedAgentId(NewAgentData|ResumeAgentData|NativeSubagentData $data): Option
    {
        if (! $data instanceof ResumeAgentData) {
            return new None();
        }

        return new Some($data->agentId);
    }

    /**
     * The run the agent was seen in, when it was.
     *
     * @param  AgentPlace  $place
     * @return Option<string>
     */
    private function observedHostId(AgentPlace $place): Option
    {
        if (! $place instanceof ObservedInRun) {
            return new None();
        }

        return new Some($place->hostId);
    }
}
