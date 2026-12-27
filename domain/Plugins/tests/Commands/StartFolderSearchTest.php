<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Domain\Plugins\Commands\StartFolderSearch\StartFolderSearchCommand;
use Domain\Plugins\Commands\SwitchPluginOff\SwitchPluginOffCommand;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Support\RunsPluginChecks;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartFolderSearchCommand::class)]
final class StartFolderSearchTest extends EngineTestCase
{
    use RunsPluginChecks;

    public function test_it_puts_a_search_in_the_line_that_counts_as_no_check(): void
    {
        $pluginId = $this->switchedOnPlugin(self::CAPTURED);

        Bus::fake([RunPluginCheck::class]);

        $searchId = $this->dispatch(new StartFolderSearchCommand($pluginId, self::PROJECT))->id;

        $runs = Plugin::query()->findOrFail($pluginId)->checkRuns();
        $search = $runs->clone()->forFolderSearch()->findOrFail($searchId);

        $this->assertSame(
            [RunReach::Folders, CheckTrigger::Schedule, CheckRunState::Queued],
            [$search->reach, $search->trigger, $search->state],
        );

        $this->assertSame(0, $runs->clone()->forChecks()->count());

        Bus::assertDispatched(
            RunPluginCheck::class,
            static fn (RunPluginCheck $job): bool => $job->runId === $searchId,
        );
    }

    public function test_a_project_the_plugin_is_off_for_is_not_searched(): void
    {
        $pluginId = $this->switchedOnPlugin(self::CAPTURED);
        $choice = Plugin::query()->findOrFail($pluginId)->projectPlugins()->firstOrFail();

        $this->dispatch(new SwitchPluginOffCommand($pluginId, self::PROJECT, $choice->grant_revision));

        $this->assertThrows(
            fn () => $this->dispatch(new StartFolderSearchCommand($pluginId, self::PROJECT)),
            ModelNotFoundException::class,
        );
    }
}
