<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateProjectBackupCommand::class)]
final class CreateProjectBackupTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_backup_of_the_project_folder_is_started_and_written_after_the_commit(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Bus::fake([BackUpProjectStorage::class]);

        $backup = $this->dispatch(new CreateProjectBackupCommand($project->id));
        $stored = Project::query()->findOrFail($project->id);
        $operation = $stored->allOperations()->last();

        $this->assertSame($stored->getFolderStorage()->id, $backup->storageId);
        $this->assertTrue($backup->location->isEmpty());
        $this->assertSame(StorageOperationType::Backup, $operation->type);

        Bus::assertDispatched(
            BackUpProjectStorage::class,
            static fn (BackUpProjectStorage $job): bool => $job->operationId === $operation->id,
        );
    }

    public function test_a_project_without_a_folder_the_agents_reach_is_refused(): void
    {
        $this->actor();

        $this->agentsDocker();

        $project = $this->projectIn('');

        $this->expectExceptionObject(ProjectRefused::sourceUnreachable());

        $this->dispatch(new CreateProjectBackupCommand($project->id));
    }
}
