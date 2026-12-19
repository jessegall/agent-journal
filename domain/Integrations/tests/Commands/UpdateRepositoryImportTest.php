<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Models\Project;
use Illuminate\Support\Facades\Bus;

#[CommandTest(UpdateRepositoryImportCommand::class)]
final class UpdateRepositoryImportTest extends EngineTestCase
{
    use SeedsIntegrations;

    private Actor $owner;

    public function test_a_cloned_import_keeps_the_project_it_was_made_with(): void
    {
        $import = $this->waitingImport();

        $updated = $this->dispatch(
            new UpdateRepositoryImportCommand(
                $import->id,
                UpdateRepositoryImportData::fromRepositoryImportStatus(RepositoryImportStatus::Cloned),
            ),
        );

        $this->assertSame(RepositoryImportStatus::Cloned, $updated->status);
        $this->assertSame($import->projectId->get(), $updated->projectId->get());
        $this->assertCount(1, Project::query()->newestNumberFirst()->listable()->get());
    }

    public function test_a_failed_import_is_marked_failed(): void
    {
        $import = $this->waitingImport();

        $updated = $this->dispatch(
            new UpdateRepositoryImportCommand(
                $import->id,
                UpdateRepositoryImportData::fromRepositoryImportStatus(RepositoryImportStatus::Failed),
            ),
        );

        $this->assertSame(RepositoryImportStatus::Failed, $updated->status);
    }

    public function test_a_failed_import_ends_the_work_of_filling_its_volume_with_why(): void
    {
        $import = $this->waitingImport();
        $note = __('integrations.clone.commit_gone');

        $this->dispatch(new UpdateRepositoryImportCommand($import->id, UpdateRepositoryImportData::failed($note)));

        $operations = Project::query()->findOrFail($import->projectId->get())->allOperations();
        $fill = $operations->firstWhere('type', StorageOperationType::Fill);

        $this->assertSame(StorageOperationStatus::Failed, $fill->status);
        $this->assertSame($note, $fill->outcome->get());
    }

    public function test_an_import_that_ended_cannot_move_again(): void
    {
        $import = $this->waitingImport();

        $this->dispatch(
            new UpdateRepositoryImportCommand(
                $import->id,
                UpdateRepositoryImportData::fromRepositoryImportStatus(RepositoryImportStatus::Failed),
            ),
        );

        $command = new UpdateRepositoryImportCommand(
            $import->id,
            UpdateRepositoryImportData::fromRepositoryImportStatus(RepositoryImportStatus::Cloned),
        );

        $this->assertThrows(fn () => $this->dispatch($command), RepositoryImportRefused::class);
    }

    private function waitingImport(): RepositoryImportResource
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $this->owner = $this->actor();

        $account = $this->connectedAccount($this->owner);

        return $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData()));
    }
}
