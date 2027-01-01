<?php

declare(strict_types=1);

namespace Domain\TestExtension\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Settings\Settings;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentChangeAccess;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\TestExtension\Exceptions\NotesRefused;
use Domain\TestExtension\Listeners\KeepProgramAllowance;
use Domain\TestExtension\Models\ProgramAllowance;

/**
 * Finds who switched on adding programs, and refuses where no program may be added for the agent.
 */
final readonly class ProgramAllowanceFinder
{
    public function __construct(
        private Settings $settings,
        private AgentsApi $agents,
        private AgentChangeAccess $access,
    ) {}

    /**
     * The allowance, for an actor who may change the agent while a user has switched adding programs on.
     */
    public function find(Actor $actor, string $agentActorId): ProgramAllowance
    {
        if (! $this->canChange($actor, $agentActorId)) {
            throw NotesRefused::notYourAgent();
        }

        $allowance = ProgramAllowance::query()->option();

        if (! $this->settings->switchOf(KeepProgramAllowance::SETTING) || $allowance->isEmpty()) {
            throw NotesRefused::programsOff();
        }

        return $allowance->get();
    }

    /**
     * Whether the actor may change the agent of the actor id.
     */
    private function canChange(Actor $actor, string $agentActorId): bool
    {
        return $this->agents
            ->findFirst(AgentFilters::forActors($agentActorId))
            ->map(fn (AgentContract $agent): bool => $this->access->mayChange($actor, $agent->id))
            ->getOrElse(false);
    }
}
