<?php

declare(strict_types=1);

namespace Tests\Fixtures\Projects;

use App\Deprecated\Projects\Commands\GiveProjectToAgent\GiveProjectToAgentCommand;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Models\SessionProject;
use Tests\Deprecated\Support\Seeding\TestJournal;

final class SessionProjectFixture
{
    public static function open(TestJournal $journal): SessionProject
    {
        $journal->owner()->exportFolders(['orchard' => '/srv/orchard', 'books' => '/srv/books'])->idleAgent('Writer');
        $folder = $journal->readyFolder('orchard', 'Orchard');
        $agent = $journal->agentCalled('Writer');
        $journal->asOwner(new GiveProjectToAgentCommand($folder->project_id, $agent->id, WorkspaceMode::Direct));
        $session = $journal->startSession('Writer', 'First')->sessionCalled('First');

        return AgentSessionResolver::one($session->id)->resolve()->projects->sole();
    }
}
