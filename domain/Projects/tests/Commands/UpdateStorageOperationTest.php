<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProjectStorage\CreateProjectStorageCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use PhpOption\None;

#[Tests(UpdateStorageOperationCommand::class)]
final class UpdateStorageOperationTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_progress_is_kept_and_the_same_end_twice_changes_nothing(): void
    {
        [$project, $operationId] = $this->runningOperation();

        $this->update($project, $operationId, StorageOperationStatus::Running, 1);
        $this->update($project, $operationId, StorageOperationStatus::Done, 2);
        $this->update($project, $operationId, StorageOperationStatus::Done, 2);

        $this->assertDatabaseHas('storage_operations', ['id' => $operationId, 'status' => 'done', 'progress' => 2]);
    }

    public function test_work_that_ended_otherwise_is_refused(): void
    {
        [$project, $operationId] = $this->runningOperation();

        $this->update($project, $operationId, StorageOperationStatus::Failed, 1);

        $this->expectExceptionObject(ProjectRefused::operationEnded());

        $this->update($project, $operationId, StorageOperationStatus::Done, 2);
    }

    /**
     * A project with the work that prepares its volume, still running.
     *
     * @return array{Project, string}
     */
    private function runningOperation(): array
    {
        $this->actor();

        $this->agentsDocker();

        Bus::fake([PrepareProjectVolume::class]);

        $project = $this->projectIn('');

        $this->dispatch(new CreateProjectStorageCommand($project->id));

        return [
            $project,
            $project->allOperations()->sole()->id,
        ];
    }

    /**
     * @param  Project  $project
     * @param  string  $operationId
     * @param  StorageOperationStatus  $status
     * @param  int  $progress
     * @return void
     */
    private function update(Project $project, string $operationId, StorageOperationStatus $status, int $progress): void
    {
        $data = UpdateStorageOperationData::from([
            'status' => $status,
            'progress' => $progress,
            'outcome' => '',
            'volume' => None::create(),
        ]);

        $this->dispatch(new UpdateStorageOperationCommand($project->id, $operationId, $data));
    }
}
