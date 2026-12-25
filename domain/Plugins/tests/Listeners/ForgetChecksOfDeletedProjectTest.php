<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Listeners;

use Domain\Plugins\Jobs\DeleteCheckMemory;
use Domain\Plugins\Listeners\ForgetChecksOfDeletedProject;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsFindings;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;

#[ListenerTest(ForgetChecksOfDeletedProject::class)]
final class ForgetChecksOfDeletedProjectTest extends PluginPageTestCase
{
    use SeedsFindings;

    public function test_the_checks_of_a_deleted_project_go_with_it(): void
    {
        $choice = $this->choiceWithRules();

        $this->runWithFindings($choice);

        Queue::fake([DeleteCheckMemory::class, RemoveProjectLeftover::class]);

        $delete = DeleteProjectData::new(destination: ProjectRecords::NO_PROJECT);

        $this->dispatch(new DeleteProjectCommand($choice->projectId, $delete));

        $this->assertDatabaseMissing('plugin_check_runs', ['project_id' => $choice->projectId]);
    }
}
