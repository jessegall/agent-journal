<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Shell\Models\Process;
use Domain\Plugins\Commands\ChangeProjectPluginSettings\ChangeProjectPluginSettingsCommand;
use Domain\Plugins\Commands\StartPluginCheck\StartPluginCheckCommand;
use Domain\Plugins\Data\CheckCoverageData;
use Domain\Plugins\Data\UpdateProjectPluginSettingsData;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\ReportedFinding;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Support\CheckLine;
use Domain\Plugins\Tests\Support\RunsPluginChecks;
use LogicException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartPluginCheckCommand::class)]
final class StartPluginCheckTest extends EngineTestCase
{
    use RunsPluginChecks;

    public function test_each_report_gives_its_one_outcome_tied_to_the_exact_snapshot(): void
    {
        $pluginId = $this->switchedOnPlugin(self::CAPTURED);

        foreach ([
            [self::passed(), CheckRunState::Passed],
            [self::reportWithFinding(CheckRunState::Findings), CheckRunState::Findings],
            [new CheckReport(CheckRunState::Incomplete, [], CheckCoverageData::from([])), CheckRunState::Incomplete],
        ] as [$report, $state]) {
            $this->scannerPrints($report);

            $run = $this->dispatch(new StartPluginCheckCommand($pluginId, self::PROJECT));
            $ended = Plugin::query()->findOrFail($pluginId)->checkRuns()->findOrFail($run->id);

            $this->assertSame($state, $ended->state);
            $this->assertSame('abc', $ended->head);
            $this->assertSame(count($report->findings), $ended->findings_count);
            $this->assertSame(array_column($report->findings, 'path'), $ended->findings()->pluck('path')->all());
        }
    }

    public function test_a_release_that_brings_no_image_needs_an_update_and_is_not_scanned(): void
    {
        $this->prepareProject(self::CAPTURED);

        $pluginId = $this->switchOn($this->stageWithoutImage());

        $this->scanner = static fn (): never => throw new LogicException('No scanner may start.');

        $this->assertThrows(
            fn () => $this->dispatch(new StartPluginCheckCommand($pluginId, self::PROJECT)),
            static fn (PluginRefused $refused): bool => $refused->refusal === 'plugin.needs_update'
                && str_contains($refused->getMessage(), route('plugins.show', $pluginId)),
        );

        $this->assertSame(0, Plugin::query()->findOrFail($pluginId)->checkRuns()->count());
    }

    public function test_a_check_with_nothing_changed_passes_without_a_scanner(): void
    {
        $pluginId = $this->switchedOnPlugin("head\tabc\nreach\tchanges\nfile\tf00\t3\ta.php\nresult\tcaptured\n");

        $this->scanner = static fn (): never => throw new LogicException('No scanner may start.');

        $run = $this->dispatch(new StartPluginCheckCommand($pluginId, self::PROJECT));
        $ended = Plugin::query()->findOrFail($pluginId)->checkRuns()->findOrFail($run->id);

        $this->assertTrue($ended->state->is(CheckRunState::Passed));
        $this->assertSame('no-changes', $ended->coverage->reason->get());
    }

    public function test_a_check_by_hand_reads_only_the_paths_the_project_set_for_the_plugin(): void
    {
        $pluginId = $this->switchedOnPlugin("head\tabc\nfile\tf00\t3\tapp/Order.php\nresult\tcaptured\n");
        $choice = Plugin::query()->findOrFail($pluginId)->projectPlugins()->firstOrFail();
        $data = UpdateProjectPluginSettingsData::new([], ['app/**'], CheckRuns::Manual, $choice->grant_revision);

        $this->scannerPrints(new CheckReport(CheckRunState::Findings, [
            new ReportedFinding('line-width', 'app/Order.php', 3),
            new ReportedFinding('line-width', 'domain/Order.php', 3),
            new ReportedFinding('line-width', 'app/notes.md', 3),
        ], CheckCoverageData::from([])));

        $this->dispatch(new ChangeProjectPluginSettingsCommand($pluginId, $choice->id, $data));

        $run = $this->dispatch(new StartPluginCheckCommand($pluginId, self::PROJECT));
        $ended = Plugin::query()->findOrFail($pluginId)->checkRuns()->findOrFail($run->id);

        $this->assertSame(['app/Order.php'], $ended->findings()->pluck('path')->all());
    }

    public function test_a_changing_checkout_or_no_report_fails_and_a_second_delivery_changes_nothing(): void
    {
        $pluginId = $this->switchedOnPlugin("head\tabc\nresult\tchanging\n");

        $this->scannerPrints(self::passed());

        $run = $this->dispatch(new StartPluginCheckCommand($pluginId, self::PROJECT));

        dispatch(new RunPluginCheck($pluginId, $run->id));

        $ended = Plugin::query()->findOrFail($pluginId)->checkRuns()->findOrFail($run->id);

        $this->assertSame(CheckRunState::Failed, $ended->state);
        $this->assertSame('changing', $ended->reason);
    }

    public function test_a_check_a_person_starts_takes_a_persons_turn_in_the_line(): void
    {
        $pluginId = $this->switchedOnPlugin(self::CAPTURED);

        $this->scannerPrints(self::passed());

        $started = $this->dispatch(new StartPluginCheckCommand($pluginId, self::PROJECT));
        $run = Plugin::query()->findOrFail($pluginId)->checkRuns()->findOrFail($started->id);
        $process = Process::query()->forWork(CheckLine::workOf($run))->sole();

        $this->assertLessThan(1 << 40, $process->queue_order);
    }

    public function test_a_project_the_plugin_is_not_on_for_is_refused(): void
    {
        $pluginId = $this->switchedOnPlugin(self::CAPTURED);

        $this->assertThrows(
            fn () => $this->dispatch(new StartPluginCheckCommand($pluginId, '01JOTHERPROJECTAAAAAAAAAAA')),
            PluginRefused::class,
        );

        $this->assertSame(0, Plugin::query()->findOrFail($pluginId)->checkRuns()->forChecks()->count());
    }
}
