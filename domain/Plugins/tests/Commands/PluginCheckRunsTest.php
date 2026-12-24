<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Models\User;
use Carbon\CarbonImmutable;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\CancelPluginCheck\CancelPluginCheckCommand;
use Domain\Plugins\Commands\RetryPluginCheck\RetryPluginCheckCommand;
use Domain\Plugins\Commands\StartPluginCheck\StartPluginCheckCommand;
use Domain\Plugins\Commands\StartWholeRun\StartWholeRunCommand;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Commands\UpdateProjectPluginSettings\UpdateProjectPluginSettingsCommand;
use Domain\Plugins\Contracts\PluginChecker;
use Domain\Plugins\Data\CheckCoverageData;
use Domain\Plugins\Data\UpdateProjectPluginSettingsData;
use Domain\Plugins\Dto\CheckerDescription;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\FilesToCheck;
use Domain\Plugins\Dto\ReportedFinding;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Jobs\WholeRunStarter;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Support\CodeCommandmentsChecker;
use Domain\Plugins\Tests\Support\StagesPluginReleases;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Illuminate\Support\Collection;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(StartPluginCheckCommand::class)]
#[CommandTest(CancelPluginCheckCommand::class)]
#[CommandTest(RetryPluginCheckCommand::class)]
#[CommandTest(StartWholeRunCommand::class)]
final class PluginCheckRunsTest extends EngineTestCase
{
    use StagesPluginReleases;

    private const string PROJECT = '01JPROJECTAAAAAAAAAAAAAAAA';

    private const string CHECKOUT = '01JCHECKOUTAAAAAAAAAAAAAAA';

    private const string CAPTURED = "head\tabc\nfile\tf00\t3\ta.php\nresult\tcaptured\n";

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

    public function test_the_clock_starts_one_check_of_the_whole_project_at_night(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-02-01 11:00:00'));

        $pluginId = $this->switchedOnPlugin(self::CAPTURED);
        $this->checkerReports(self::passed());

        $runs = Plugin::query()->findOrFail($pluginId)->checkRuns();
        $round = fn () => $this->app->call(new WholeRunStarter()->handle(...));

        $round();

        $this->assertSame(0, $runs->count());

        $this->travelTo(CarbonImmutable::parse('2027-02-02 01:00:00'));

        $round();
        $round();

        $run = $runs->sole();

        $this->assertTrue($run->reach->is(RunReach::Project));
        $this->assertTrue($run->trigger->is(CheckTrigger::Schedule));
        $this->assertTrue($run->state->is(CheckRunState::Passed));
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
            static function (CheckerDescription $description, CheckoutSnapshot $copy, FilesToCheck $files) use (&$seen) {
                foreach (['app/Order.php', 'domain/Order.php', 'app/notes.md'] as $path) {
                    $seen[$path] = $files->holds($path);
                }

                return self::passed();
            },
        );

        $this->app->instance(CodeCommandmentsChecker::class, $checker);

        $this->dispatch(new UpdateProjectPluginSettingsCommand($pluginId, $choice->id, $data));
        $this->dispatch(new StartPluginCheckCommand($pluginId, self::PROJECT));

        $this->assertSame(['app/Order.php' => true, 'domain/Order.php' => false, 'app/notes.md' => false], $seen);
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

    public function test_an_ended_run_cannot_be_cancelled_and_is_retried_as_a_new_run(): void
    {
        $pluginId = $this->switchedOnPlugin(self::CAPTURED);

        $this->checkerReports(self::passed());

        $run = $this->dispatch(new StartPluginCheckCommand($pluginId, self::PROJECT));

        $this->assertFalse($this->dispatch(new CancelPluginCheckCommand($pluginId, $run->id)));

        $again = $this->dispatch(new RetryPluginCheckCommand($pluginId, $run->id));

        $this->assertNotSame($run->id, $again->id);
        $this->assertSame(2, Plugin::query()->findOrFail($pluginId)->checkRuns()->count());
    }

    public function test_a_project_the_plugin_is_not_on_for_is_refused(): void
    {
        $pluginId = $this->switchedOnPlugin(self::CAPTURED);

        $this->assertThrows(
            fn () => $this->dispatch(new StartPluginCheckCommand($pluginId, '01JOTHERPROJECTAAAAAAAAAAA')),
            PluginRefused::class,
        );

        $this->assertSame(0, Plugin::query()->findOrFail($pluginId)->checkRuns()->count());
    }

    /**
     * @return CheckReport
     */
    private static function passed(): CheckReport
    {
        return new CheckReport(CheckRunState::Passed, [], CheckCoverageData::from([]));
    }

    /**
     * @return CheckReport
     */
    private static function reportWithFinding(CheckRunState $state): CheckReport
    {
        return new CheckReport($state, [new ReportedFinding('line-width', 'a.php', 3)], CheckCoverageData::from([]));
    }

    /**
     * @return void
     */
    private function checkerReports(CheckReport $report): void
    {
        $checker = $this->createStub(PluginChecker::class);

        $checker->method('key')->willReturn('code-commandments');
        $checker->method('reportOn')->willReturn($report);

        $this->app->instance(CodeCommandmentsChecker::class, $checker);
    }

    /**
     * The shipped plugin switched on by an owner for the project, whose snapshot container prints the text given.
     */
    private function switchedOnPlugin(string $printed): string
    {
        $owner = $this->actor();

        User::query()->whereKey($owner->actorId())->update(['is_owner' => true]);

        $projects = $this->createStub(ProjectsApi::class);

        $projects->method('findMany')->willReturn(new Collection([$this->createStub(ProjectContract::class)]));
        $projects->method('findFirst')->willReturn(new None());
        $projects->method('checkoutSourceOf')->willReturn(new Some(MountSource::of('journal-project-checkout')));

        $this->app->instance(ProjectsApi::class, $projects);

        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('resultWithoutNetwork')->willReturn(new ContainerResult(new Some(0), $printed));

        $this->app->instance(ShortLivedContainerRunner::class, $containers);

        $release = $this->stageShipped();

        $this->dispatch(new ApprovePluginReleaseCommand($release->pluginId, $release->id, $release->digest));

        $this->dispatch(
            new SwitchPluginOnCommand($release->pluginId, $release->id, self::PROJECT, 0, new Some(self::CHECKOUT)),
        );

        return $release->pluginId;
    }
}
