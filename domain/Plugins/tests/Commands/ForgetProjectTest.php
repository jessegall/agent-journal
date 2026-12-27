<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Plugins\Commands\ForgetProject\ForgetProjectCommand;
use Domain\Plugins\Commands\GiveFindings\GiveFindingsCommand;
use Domain\Plugins\Data\GiveFindingsData;
use Domain\Plugins\Dto\FindingFilter;
use Domain\Plugins\Jobs\DeleteCheckMemory;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsFindings;
use Domain\Tasks\TasksDomain;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\CommandTest;

#[RequiresOptionalDomain(TasksDomain::class)]
#[CommandTest(ForgetProjectCommand::class)]
final class ForgetProjectTest extends PluginPageTestCase
{
    use SeedsFindings;

    /**
     * The tables of what the plugins keep of a project.
     */
    private const array TABLES = ['project_plugins', 'plugin_check_runs', 'plugin_finding_tasks'];

    public function test_nothing_the_plugins_keep_of_the_project_is_left(): void
    {
        $choice = $this->choiceWithRules();
        $run = $this->runWithFindings($choice);
        $release = PluginRelease::queryUnder(Plugin::query())->findOrFail($choice->releaseId)->asResource();
        $kept = $this->switchedOnFor($this->projectWithCheckout(), $release);

        $give = GiveFindingsData::new('Repair', $this->agentActor()->actorId(), false, new FindingFilter(), [], []);

        $this->dispatch(new GiveFindingsCommand($run->plugin_id, $run->id, $give));

        foreach (self::TABLES as $table) {
            $this->assertDatabaseHas($table, ['project_id' => $choice->projectId]);
        }

        Queue::fake([DeleteCheckMemory::class]);

        $this->dispatch(new ForgetProjectCommand($choice->projectId));

        foreach (self::TABLES as $table) {
            $this->assertDatabaseMissing($table, ['project_id' => $choice->projectId]);
        }

        $this->assertDatabaseHas('project_plugins', ['project_id' => $kept->projectId]);

        Queue::assertPushed(DeleteCheckMemory::class, 1);
    }

    public function test_a_project_no_plugin_was_ever_on_for_has_no_memory_to_delete(): void
    {
        Queue::fake([DeleteCheckMemory::class]);

        $this->dispatch(new ForgetProjectCommand((string) Str::ulid()));

        Queue::assertNothingPushed();
    }
}
