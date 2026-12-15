<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CleanProjectLeftover\CleanProjectLeftoverCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Events\ProjectLeftoverCleaned;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[CommandTest(CleanProjectLeftoverCommand::class)]
final class CleanProjectLeftoverTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_deleted_project_whose_leftovers_are_gone_is_marked_cleaned(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Bus::fake([RemoveProjectLeftover::class]);

        $created = $this->dispatch(new DeleteProjectCommand($project->id, DeleteProjectData::from([])));

        $this->recordEvents();

        $cleaned = $this->dispatch(new CleanProjectLeftoverCommand($created->id));

        $this->assertTrue($cleaned->isCleaned);
        $this->assertRaised(ProjectLeftoverCleaned::class);
    }
}
