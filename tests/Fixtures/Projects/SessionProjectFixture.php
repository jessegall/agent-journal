<?php

declare(strict_types=1);

namespace Tests\Fixtures\Projects;

use App\Projects\Commands\GiveProjectToAgent\GiveProjectToAgentCommand;
use App\Projects\Enums\WorkspaceMode;
use App\Resolvers\Sessions\SessionProjectResolver;
use App\Sessions\Models\SessionProject;
use Tests\Support\Seeding\TestJournal;

final class SessionProjectFixture
{
    public static function open(TestJournal $journal): SessionProject
    {
        $journal->owner()->exportFolders(['orchard' => '/srv/orchard', 'books' => '/srv/books'])->idleAgent('Writer');
        $folder = $journal->readyFolder('orchard', 'Orchard');
        $agent = $journal->agentCalled('Writer');
        $journal->asOwner(new GiveProjectToAgentCommand($folder->project_id, $agent->id, WorkspaceMode::Direct));
        $session = $journal->openSession('Writer', 'First')->sessionCalled('First');

        return SessionProjectResolver::forSession($session->id)->many()->resolve()->sole();
    }
}
