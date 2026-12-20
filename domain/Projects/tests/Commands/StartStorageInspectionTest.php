<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\StartStorageInspection\StartStorageInspectionCommand;
use Domain\Projects\Jobs\InspectStorage;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(StartStorageInspectionCommand::class)]
final class StartStorageInspectionTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_inspection_is_queued_for_the_project(): void
    {
        $this->actor();

        $project = $this->projectIn('/projects/atlas');

        Bus::fake([InspectStorage::class]);

        $this->dispatch(new StartStorageInspectionCommand($project->id));

        Bus::assertDispatched(
            InspectStorage::class,
            static fn (InspectStorage $job): bool => $job->projectId === $project->id,
        );
    }
}
