<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Models\Agents\Agent;
use App\Models\Projects\Project;
use App\Models\Projects\ProjectImport;
use App\Projects\Commands\FinishProjectImport\FinishProjectImportCommand;
use App\Projects\Enums\ProjectCloneResult;
use App\Projects\Enums\ProjectImportStatus;
use App\Projects\Enums\ProjectSourceType;
use App\Support\ActorReference;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A published clone becomes exactly one project with its environment and main agent, even delivered twice; a result
 * of an attempt no longer current changes nothing, and a failure keeps its reason for a retry (stories 'Open the new
 * project', 'Recover publication', 'Double submit').
 */
#[TestsCommand(FinishProjectImportCommand::class)]
final class FinishProjectImportTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_published_clone_makes_one_project_with_its_environment_and_main_agent_once(): void
    {
        $import = $this->reserved();
        $projects = Project::query()->count();

        $first = $this->finish($import, 1, ProjectCloneResult::Published);
        $again = $this->finish($import, 1, ProjectCloneResult::Published);

        $read = ProjectImport::query()->findOrFail($import->id);
        $main = Agent::query()->where('project_id', $first)->sole()->currentWorkspace()->get();
        $this->assertSame(
            [$first, $projects + 1, ProjectImportStatus::Ready, $read->environment_id, ProjectSourceType::Import],
            [$again, Project::query()->count(), $read->status, $main->environmentId, $main->sourceType],
        );
    }

    public function test_a_published_clone_is_mounted_under_its_name_and_a_second_of_that_name_under_its_id_end(): void
    {
        $first = $this->finish($this->reserved(), 1, ProjectCloneResult::Published);
        $second = $this->finish($this->reservedAgain('key-2'), 1, ProjectCloneResult::Published);

        $later = Project::findForId((string) $second);
        $this->assertSame(
            ['/projects/shop', '/projects/shop-'.strtolower(substr($later->id, -6))],
            [Project::findForId((string) $first)->containerFolder(), $later->containerFolder()],
        );
    }

    public function test_an_outdated_attempt_changes_nothing_and_a_failure_keeps_its_reason(): void
    {
        $import = $this->reserved();

        $this->assertNull($this->finish($import, 7, ProjectCloneResult::Published));
        $this->assertSame(ProjectImportStatus::Pending, $import->fresh()?->status);

        $this->finish($import, 1, ProjectCloneResult::NotFoundOrPrivate);

        $this->assertSame(
            [ProjectImportStatus::Failed, ProjectCloneResult::NotFoundOrPrivate->failureText()],
            [$import->fresh()?->status, $import->fresh()?->failure],
        );
    }

    private function reserved(): ProjectImport
    {
        $this->journal->owner();

        return $this->reservedAgain('key-1');
    }

    private function reservedAgain(string $key): ProjectImport
    {
        return ProjectImport::create(
            ActorReference::forUser($this->journal->ownerUser()->id),
            $key,
            'https://github.com/acme/shop.git',
            $this->journal->enrolledHost()->hostId,
        );
    }

    private function finish(ProjectImport $import, int $attempt, ProjectCloneResult $result): string|null
    {
        return $this->journal->asSystem(new FinishProjectImportCommand($import->id, $attempt, $result));
    }
}
