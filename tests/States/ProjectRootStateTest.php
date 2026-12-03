<?php

declare(strict_types=1);

namespace Tests\States;

use App\Sessions\Events\SessionProjectAdmitted;
use App\Sessions\Events\SessionProjectReleased;
use App\States\ProjectRootState;
use App\States\ProjectState;
use App\States\StartPayloads\SessionStart;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\Seeding\StateHandle;
use Tests\Support\TestProjects;
use Tests\TestCase;

#[TestsState(ProjectRootState::class)]
final class ProjectRootStateTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    public function test_a_session_holds_its_admitted_project_until_released(): void
    {
        $this->journal->owner()->agent('Writer');
        $session = $this->journal->sessionOf('Writer');
        $project = TestProjects::local();
        $root = new ProjectRootState(new SessionStart($session->target));
        $work = new ProjectState(ProjectRootState::startFor($session->target, $project->id));

        $this->journal->stateOn('Writer', $root, fn (StateHandle $state) => $state
            ->event(new SessionProjectAdmitted($session->id, $project->id), fn (StateAssert $root) => $root->isLive()));

        $this->journal->stateOn('Writer', $work, fn (StateHandle $state) => $state
            ->event(
                new SessionProjectReleased($session->id, $project->id),
                fn (StateAssert $frame) => $frame->isFinished(),
            ));
    }
}
