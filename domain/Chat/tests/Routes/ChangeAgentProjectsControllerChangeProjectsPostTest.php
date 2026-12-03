<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Agents\Dtos\AgentProjectChoice;
use App\Agents\Dtos\AgentProjectSet;
use App\Projects\Commands\ChangeAgentProjects\ChangeAgentProjectsCommand;
use App\Projects\Enums\WorkspaceMode;
use Domain\Chat\ChatDomain;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'chat.change-projects')]
final class ChangeAgentProjectsControllerChangeProjectsPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member')->idleAgent('Writer')->project('Manual');
        $agent = $journal->agentCalled('Writer');
        $project = $journal->projectCalled('Manual');
        $choice = new AgentProjectChoice($project->id, WorkspaceMode::Direct);

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $agent->id])
            ->payload([
                'readAtRevision' => 3,
                'projects' => [['projectId' => $project->id, 'mode' => 'direct']],
                'mainProjectId' => $project->id,
            ])
            ->expects(ChangeAgentProjectsCommand::class, [
                'agentId' => $agent->id,
                'readAtRevision' => 3,
                'projects' => new AgentProjectSet([$choice], $project->id),
            ])
            ->hiddenFrom('Member');
    }
}
