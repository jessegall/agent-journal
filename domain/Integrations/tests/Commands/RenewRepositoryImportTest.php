<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Docker\Contracts\DockerService;
use Domain\Integrations\Commands\RenewRepositoryImport\RenewRepositoryImportCommand;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Integrations\Support\RepositoryImportSource;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Commands\RetryProjectImport\RetryProjectImportCommand;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Models\Project;
use Illuminate\Support\Facades\Http;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RenewRepositoryImportCommand::class)]
final class RenewRepositoryImportTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_failed_clone_clones_the_newest_commit_again_into_the_same_project(): void
    {
        $failed = $this->failedImport();

        $again = $this->tryAgain($failed);
        $project = $this->domain(ProjectsApi::class)->findOrFailById($failed->projectId->get());

        $this->assertNotSame($failed->id, $again->id);
        $this->assertSame($failed->projectId->get(), $again->projectId->get());

        $fills = Project::query()->findOrFail($project->id)->allOperations()->where('type', StorageOperationType::Fill);

        $this->assertCount(2, $fills);
        $this->assertCount(1, Project::query()->newestNumberFirst()->listable()->get());
    }

    public function test_a_failed_clone_of_a_chosen_branch_clones_that_branch_again(): void
    {
        $failed = $this->failedImport(self::SECOND_BRANCH);

        $again = $this->tryAgain($failed);

        $this->assertDatabaseHas('repository_imports', [
            'id' => $again->id,
            'branch' => self::SECOND_BRANCH,
        ]);
    }

    public function test_it_clones_with_the_account_the_project_uses_by_now(): void
    {
        $failed = $this->failedImport();
        $second = $this->namedAccount($this->current()->actor(), 'Build checker', 'a-second-fake-token');

        $this->chooseAccount($second->id, $failed->projectId->get());

        $again = $this->tryAgain($failed);

        $this->assertDatabaseHas('repository_imports', [
            'id' => $again->id,
            'account_id' => $second->id,
        ]);
    }

    public function test_an_account_that_cannot_clone_any_more_gets_no_new_try(): void
    {
        $failed = $this->failedImport();

        $this->connectGithubInAnotherWay();

        $this->expectException(IntegrationAccountRefused::class);

        $this->tryAgain($failed);
    }

    public function test_a_new_try_asks_github_nothing_and_the_clone_reads_the_newest_commit(): void
    {
        $failed = $this->failedImport(self::SECOND_BRANCH);
        $asked = Http::recorded()->count();

        $again = $this->tryAgain($failed);

        Http::assertSentCount($asked);
        $this->assertTrue($again->commit->isEmpty());

        $this->app->instance(DockerService::class, new SeenDocker());

        $this->app->make(RepositoryImportSource::class)->bring($again->fillOperationId->get(), 'volume');

        $this->assertDatabaseHas('repository_imports', [
            'id' => $again->id,
            'commit' => self::SECOND_COMMIT,
        ]);
    }

    /**
     * The import of a new try for the project of the failed one.
     */
    private function tryAgain(RepositoryImportResource $failed): RepositoryImportResource
    {
        $fill = $this->dispatch(new RetryProjectImportCommand($failed->projectId->get()));

        return RepositoryImport::query()->forFill($fill->id)->firstOrFail()->asResource();
    }
}
