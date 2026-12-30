<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Docker\Dto\MountSource;
use Domain\Plugins\Commands\ChangeProjectPluginSettings\ChangeProjectPluginSettingsCommand;
use Domain\Plugins\Commands\StartPluginCheck\StartPluginCheckCommand;
use Domain\Plugins\Contracts\PluginChecker;
use Domain\Plugins\Data\UpdateProjectPluginSettingsData;
use Domain\Plugins\Dto\CheckerDescription;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\FilesToCheck;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Support\CodeCommandmentsChecker;
use Domain\Plugins\Tests\Support\RunsPluginChecks;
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
            [self::reportWithFinding(CheckRunState::Incomplete), CheckRunState::Incomplete],
        ] as [$report, $state]) {
            $this->checkerReports($report);

            $run = $this->dispatch(new StartPluginCheckCommand($pluginId, self::PROJECT));
            $ended = Plugin::query()->findOrFail($pluginId)->checkRuns()->findOrFail($run->id);

            $this->assertSame($state, $ended->state);
            $this->assertSame('abc', $ended->head);
            $this->assertSame(count($report->findings), $ended->findings_count);
            $this->assertSame(array_column($report->findings, 'path'), $ended->findings()->pluck('path')->all());
        }
    }

    public function test_a_release_that_names_no_checker_of_the_journal_is_not_checked_by_another(): void
    {
        $pluginId = $this->switchedOnPlugin(self::CAPTURED);

        $checker = $this->createMock(PluginChecker::class);

        $checker->method('key')->willReturn('another');

        $checker->expects($this->never())->method('reportOn');

        $this->app->instance(CodeCommandmentsChecker::class, $checker);

        $run = $this->dispatch(new StartPluginCheckCommand($pluginId, self::PROJECT));
        $ended = Plugin::query()->findOrFail($pluginId)->checkRuns()->findOrFail($run->id);

        $this->assertSame(CheckRunState::Incomplete, $ended->state);
        $this->assertSame('checker-unknown', $ended->coverage->reason->get());
    }

    public function test_a_check_with_nothing_changed_passes_without_a_checker(): void
    {
        $pluginId = $this->switchedOnPlugin("head\tabc\nreach\tchanges\nfile\tf00\t3\ta.php\nresult\tcaptured\n");

        $checker = $this->createMock(PluginChecker::class);

        $checker->method('key')->willReturn('code-commandments');

        $checker->expects($this->never())->method('reportOn');

        $this->app->instance(CodeCommandmentsChecker::class, $checker);

        $run = $this->dispatch(new StartPluginCheckCommand($pluginId, self::PROJECT));
        $ended = Plugin::query()->findOrFail($pluginId)->checkRuns()->findOrFail($run->id);

        $this->assertTrue($ended->state->is(CheckRunState::Passed));
        $this->assertSame('no-changes', $ended->coverage->reason->get());
    }

    public function test_a_check_by_hand_reads_only_the_paths_the_project_set_for_the_plugin(): void
    {
        $pluginId = $this->switchedOnPlugin(self::CAPTURED);
        $choice = Plugin::query()->findOrFail($pluginId)->projectPlugins()->firstOrFail();
        $data = UpdateProjectPluginSettingsData::new([], ['app/**'], CheckRuns::Manual, $choice->grant_revision);
        $seen = [];

        $checker = $this->createStub(PluginChecker::class);

        $checker->method('key')->willReturn('code-commandments');

        $checker->method('reportOn')->willReturnCallback(
            static function (string $project, MountSource $data, CheckerDescription $rules, CheckoutSnapshot $copy, FilesToCheck $files) use (&$seen) {
                foreach (['app/Order.php', 'domain/Order.php', 'app/notes.md'] as $path) {
                    $seen[$path] = $files->holds($path);
                }

                return self::passed();
            },
        );

        $this->app->instance(CodeCommandmentsChecker::class, $checker);

        $this->dispatch(new ChangeProjectPluginSettingsCommand($pluginId, $choice->id, $data));
        $this->dispatch(new StartPluginCheckCommand($pluginId, self::PROJECT));

        $this->assertSame([
            'app/Order.php' => true,
            'domain/Order.php' => false,
            'app/notes.md' => false,
        ], $seen);
    }

    public function test_a_changing_checkout_or_no_report_fails_and_a_second_delivery_changes_nothing(): void
    {
        $pluginId = $this->switchedOnPlugin("head\tabc\nresult\tchanging\n");

        $this->checkerReports(self::passed());

        $run = $this->dispatch(new StartPluginCheckCommand($pluginId, self::PROJECT));

        dispatch(new RunPluginCheck($pluginId, $run->id));

        $ended = Plugin::query()->findOrFail($pluginId)->checkRuns()->findOrFail($run->id);

        $this->assertSame(CheckRunState::Failed, $ended->state);
        $this->assertSame('changing', $ended->reason);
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
