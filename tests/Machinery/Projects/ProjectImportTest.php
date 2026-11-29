<?php

declare(strict_types=1);

namespace Tests\Machinery\Projects;

use App\Models\Projects\Environment;
use App\Models\Projects\Project;
use App\Models\Projects\ProjectImport;
use App\Projects\Enums\ProjectImportStatus;
use App\Projects\Exceptions\ProjectImportRefused;
use App\Support\ActorReference;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * An import is reserved once per request key: a double submit is the same import with one volume, a changed
 * repository under that key is refused, a failed import is tried again under a new attempt whose completion alone
 * counts, and publishing sets its project and environment together (story 'Double submit').
 */
#[TestsMachinery(ProjectImport::class)]
final class ProjectImportTest extends TestCase
{
    use RefreshHookDatabase;

    private const string REPOSITORY = 'https://github.com/acme/shop.git';

    public function test_a_double_submit_is_one_import_with_one_volume_and_a_changed_repository_is_refused(): void
    {
        [$owner, $hostId] = $this->ownerAndHost();

        $first = ProjectImport::reserve($owner, 'key-1', self::REPOSITORY, $hostId);
        $again = ProjectImport::reserve($owner, 'key-1', self::REPOSITORY, $hostId);

        $this->assertSame(
            [$first->id, 1, 'shop', ProjectImportStatus::Pending, 1],
            [$again->id, ProjectImport::query()->count(), $first->label, $first->status, $first->attempt],
        );
        $this->assertStringEndsWith("-project-{$first->id}", $first->volume);
        $this->journal->assertRefused(
            ProjectImportRefused::class,
            fn () => ProjectImport::reserve($owner, 'key-1', 'https://github.com/acme/other.git', $hostId),
        );
    }

    public function test_a_failed_import_is_tried_again_under_a_new_attempt_and_an_old_completion_is_refused(): void
    {
        [$owner, $hostId] = $this->ownerAndHost();
        $import = ProjectImport::reserve($owner, 'key-1', self::REPOSITORY, $hostId);

        $import->recordFailure("clone failed\u{0007}: network unreachable");
        $import->nextAttempt();

        $this->assertSame([2, ProjectImportStatus::Pending, null], [$import->attempt, $import->status, $import->failure]);
        $this->journal->assertRefused(ProjectImportRefused::class, fn () => $import->assertCurrentAttempt(1));
        $this->journal->assertRefused(ProjectImportRefused::class, fn () => $import->nextAttempt());
    }

    public function test_publishing_sets_the_project_and_environment_together(): void
    {
        [$owner, $hostId] = $this->ownerAndHost();
        $import = ProjectImport::reserve($owner, 'key-1', self::REPOSITORY, $hostId);
        $project = Project::create('shop-import', $import->label);
        $environment = Environment::createForDefault($project);

        $import->finish($project, $environment);

        $read = ProjectImport::query()->findOrFail($import->id);
        $this->assertSame(
            [true, $project->id, $environment->id],
            [$read->isReady(), $read->project_id, $read->environment_id],
        );
    }

    /**
     * @return array{ActorReference, string}
     */
    private function ownerAndHost(): array
    {
        $this->journal->owner();

        return [ActorReference::forUser($this->journal->ownerUser()->id), $this->journal->enrolledHost()->hostId];
    }
}
