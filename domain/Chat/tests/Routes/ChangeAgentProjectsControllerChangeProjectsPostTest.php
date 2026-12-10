<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Agents\Data\AgentProjectChoiceData;
use App\Agents\Data\AgentProjectSetData;
use App\Deprecated\Projects\Commands\ChangeAgentProjects\ChangeAgentProjectsCommand;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use Domain\Chat\ChatDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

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
        $choice = new AgentProjectChoiceData($project->id, WorkspaceMode::Direct);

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
                'projects' => new AgentProjectSetData([$choice], $project->id),
            ])
            ->hiddenFrom('Member');
    }
}
