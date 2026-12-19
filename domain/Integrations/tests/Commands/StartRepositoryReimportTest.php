<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\StartRepositoryReimport\StartRepositoryReimportCommand;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Domain\Integrations\Jobs\CloneRepository;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Models\Project;
use Illuminate\Support\Facades\Bus;

#[CommandTest(StartRepositoryReimportCommand::class)]
final class StartRepositoryReimportTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_failed_clone_clones_the_newest_commit_again_into_the_same_project(): void
    {
        $failed = $this->failedImport();

        $again = $this->dispatch(new StartRepositoryReimportCommand($failed->id));
        $project = $this->domain(ProjectsApi::class)->findOrFail($failed->projectId->get());

        $this->assertNotSame($failed->id, $again->id);
        $this->assertSame($failed->projectId->get(), $again->projectId->get());
        $this->assertSame(RepositoryImportStatus::Waiting, $again->status);

        $fills = Project::query()->findOrFail($project->id)->allOperations()->where('type', StorageOperationType::Fill);

        $this->assertCount(2, $fills);
        $this->assertCount(1, Project::query()->newestNumberFirst()->listable()->get());

        Bus::assertDispatched(
            CloneRepository::class,
            static fn (CloneRepository $job): bool => $job->importId === $again->id,
        );
    }

    public function test_an_import_that_did_not_fail_is_not_cloned_again(): void
    {
        $failed = $this->failedImport();
        $again = $this->dispatch(new StartRepositoryReimportCommand($failed->id));

        $this->expectException(RepositoryImportRefused::class);

        $this->dispatch(new StartRepositoryReimportCommand($again->id));
    }

    public function test_a_failure_a_later_try_replaced_is_not_cloned_again(): void
    {
        $failed = $this->failedImport();
        $again = $this->dispatch(new StartRepositoryReimportCommand($failed->id));
        $note = __('integrations.clone.commit_gone');

        $this->dispatch(new UpdateRepositoryImportCommand($again->id, UpdateRepositoryImportData::failed($note)));

        $this->expectException(RepositoryImportRefused::class);

        $this->dispatch(new StartRepositoryReimportCommand($failed->id));
    }
}
