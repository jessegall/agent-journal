<?php

declare(strict_types=1);

namespace Tests\States;

use App\Projects\Commands\GiveProjectToAgent\GiveProjectToAgentCommand;
use App\Projects\Enums\WorkspaceMode;
use App\Resolvers\Projects\ProjectResolver;
use App\Resolvers\Sessions\SessionProjectResolver;
use App\Sessions\Events\SessionProjectAdmitted;
use App\Sessions\Events\SessionProjectReleased;
use App\States\ProjectRootState;
use App\States\ProjectState;
use App\States\StartPayloads\ProjectStart;
use App\States\StartPayloads\SessionStart;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

#[TestsState(ProjectRootState::class)]
final class ProjectRootStateTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'shell_receipts', 'session_projects'];

    public function test_a_session_holds_its_admitted_project_until_released(): void
    {
        $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])->idleAgent('Writer');
        $folder = $this->journal->readyFolder('orchard', 'Orchard');
        $writer = $this->journal->agentCalled('Writer');
        $this->journal->asOwner(new GiveProjectToAgentCommand($folder->project_id, $writer->id, WorkspaceMode::Direct));
        $this->journal->startSession('Writer', 'Writer');
        $session = $this->journal->sessionOf('Writer');
        $record = array_values(SessionProjectResolver::forSession($session->id)->many()->resolve()->all())[0];
        $path = ProjectResolver::oneById($record->project_id)->resolve()->container_folder;

        $record->admit($path);
        $first = $record->version;
        $root = new ProjectRootState(new SessionStart($session->target));
        $work = new ProjectState(new ProjectStart($session->target, $record->project_id, $path, $first->revision, $record->id));

        $this->journal->stateOn('Writer', $root, fn (StateHandle $state) => $state
            ->event(new SessionProjectAdmitted($first, $path), fn (StateAssert $root) => $root->pushed($work)));

        $record->release();
        $oldRelease = new SessionProjectReleased($record->version);
        $record->admit($path);
        $current = $record->version;
        $this->journal->stateOn('Writer', $work, fn (StateHandle $state) => $state
            ->event(
                new SessionProjectAdmitted($current, $path),
                fn (StateAssert $frame) => $frame->where('admission', [
                    'id' => $current->recordId,
                    'revision' => $current->revision,
                    'folder' => $path,
                ])->isLive(),
            )->event($oldRelease, fn (StateAssert $frame) => $frame->isLive()));

        $record->release();
        $this->journal->stateOn('Writer', $work, fn (StateHandle $state) => $state
            ->event(
                new SessionProjectReleased($record->version),
                fn (StateAssert $frame) => $frame->isFinished(),
            ));
    }
}
