<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\BreakOffStorageOperation\BreakOffStorageOperationCommand;
use Domain\Projects\Commands\CreateProjectStorage\CreateProjectStorageCommand;
use Domain\Projects\Data\BreakOffStorageOperationData;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Events\StorageOperationBrokeOff;
use Domain\Projects\Events\StorageOperationEnded;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BreakOffStorageOperationCommand::class)]
final class BreakOffStorageOperationTest extends EngineTestCase
{
    use SeedsStorage;

    /**
     * An error the server gave that nobody foresaw.
     */
    private const string ERROR = 'Docker answered 400';

    public function test_a_try_that_breaks_off_leaves_the_work_running_and_says_it_tries_again(): void
    {
        [$project, $operationId] = $this->runningOperation();

        $this->recordEvents();

        $this->breakOff($project, $operationId);

        $operation = $this->operationOf($project, $operationId);

        $this->assertSame(StorageOperationStatus::Running, $operation->status);
        $this->assertSame(__('projects.storage_job.trying_again'), $operation->outcome->get());
        $this->assertRaised(StorageOperationBrokeOff::class);
        $this->assertNotRaised(StorageOperationEnded::class);
    }

    public function test_the_work_ends_failed_with_the_error_once_its_tries_reach_the_limit(): void
    {
        [$project, $operationId] = $this->runningOperation();

        $this->recordEvents();

        foreach (range(1, StorageOperation::FAILED_TRY_LIMIT) as $try) {
            $this->breakOff($project, $operationId);
        }

        $this->assertRaised(StorageOperationEnded::class);

        $operation = $this->operationOf($project, $operationId);

        $this->assertSame(StorageOperationStatus::Failed, $operation->status);
        $this->assertSame(__('projects.storage_job.gave_up', ['error' => self::ERROR]), $operation->outcome->get());
    }

    public function test_work_that_ended_is_refused(): void
    {
        [$project, $operationId] = $this->runningOperation();

        foreach (range(1, StorageOperation::FAILED_TRY_LIMIT) as $try) {
            $this->breakOff($project, $operationId);
        }

        $this->expectExceptionObject(ProjectRefused::operationEnded());

        $this->breakOff($project, $operationId);
    }

    /**
     * Records that a try of the work broke off.
     */
    private function breakOff(Project $project, string $operationId): void
    {
        $data = BreakOffStorageOperationData::new(self::ERROR);

        $this->dispatch(new BreakOffStorageOperationCommand($project->id, $operationId, $data));
    }

    /**
     * The project's work as it is stored now.
     */
    private function operationOf(Project $project, string $operationId): StorageOperation
    {
        return Project::query()->findOrFail($project->id)->getOperation($operationId);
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

        $project = $this->projectWithRemote();

        $this->dispatch(new CreateProjectStorageCommand($project->id));

        return [$project, $project->allOperations()->sole()->id];
    }
}
