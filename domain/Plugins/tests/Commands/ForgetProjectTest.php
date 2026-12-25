<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\ForgetProject\ForgetProjectCommand;
use Domain\Plugins\Commands\GiveFindings\GiveFindingsCommand;
use Domain\Plugins\Data\GiveFindingsData;
use Domain\Plugins\Dto\FindingFilter;
use Domain\Plugins\Jobs\DeleteCheckMemory;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsFindings;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\CommandTest;

#[CommandTest(ForgetProjectCommand::class)]
final class ForgetProjectTest extends PluginPageTestCase
{
    use SeedsFindings;

    /**
     * The tables of what the plugins keep of a project.
     */
    private const array TABLES = ['project_plugins', 'plugin_check_runs', 'plugin_finding_tasks'];

    public function test_nothing_the_plugins_keep_of_a_deleted_project_is_left(): void
    {
        $choice = $this->choiceWithRules();
        $run = $this->runWithFindings($choice);
        $keptProjectId = (string) Str::ulid();

        $give = GiveFindingsData::new('Repair', $this->agentActor()->actorId(), false, new FindingFilter(), [], []);

        $this->dispatch(new GiveFindingsCommand($run->plugin_id, $run->id, $give));

        $record = (array) DB::table('project_plugins')->sole();

        DB::table('project_plugins')->insert([...$record, 'id' => (string) Str::ulid(), 'project_id' => $keptProjectId]);

        foreach (self::TABLES as $table) {
            $this->assertDatabaseHas($table, ['project_id' => $choice->projectId]);
        }

        Queue::fake([DeleteCheckMemory::class, RemoveProjectLeftover::class]);

        $delete = DeleteProjectData::new(destination: ProjectRecords::NO_PROJECT);

        $this->dispatch(new DeleteProjectCommand($choice->projectId, $delete));

        foreach (self::TABLES as $table) {
            $this->assertDatabaseMissing($table, ['project_id' => $choice->projectId]);
        }

        $this->assertDatabaseHas('project_plugins', ['project_id' => $keptProjectId]);

        Queue::assertPushed(DeleteCheckMemory::class, 1);
    }

    public function test_a_project_no_plugin_was_ever_on_for_has_no_memory_to_delete(): void
    {
        Queue::fake([DeleteCheckMemory::class]);

        $this->dispatch(new ForgetProjectCommand((string) Str::ulid()));

        Queue::assertNothingPushed();
    }
}
