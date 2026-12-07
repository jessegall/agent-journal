<?php

declare(strict_types=1);

namespace Tests\Support\Projects;

use App\Access\OwnerAuthorizerProvider;
use App\Actors\ActorStore;
use App\Inboxes\Contracts\InboxMemberPolicyRegistry as InboxMemberPolicyRegistryContract;
use App\Projects\Contracts\AgentProjectService as AgentProjects;
use App\Projects\CurrentProject;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * For a unit test: the project selection store over the test's own actors, agent projects, and whether its user uses the journal.
 */
trait BuildsCurrentProject
{
    private function currentProject(
        ActorStore $actors,
        AgentProjects $agents,
        bool $usesJournal = false,
    ): CurrentProject {
        $gate = $this->createStub(Gate::class);
        $gate->method('forUser')->willReturnSelf();
        $gate->method('allows')->willReturn($usesJournal);

        return new CurrentProject(
            $actors,
            $agents,
            new OwnerAuthorizerProvider(
                $actors,
                $this->createStub(InboxMemberPolicyRegistryContract::class),
                $gate,
            ),
        );
    }
}
