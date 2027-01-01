<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Models;

use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\RevokePluginRelease\RevokePluginReleaseCommand;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Data\CheckCoverageData;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\ReportedFinding;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\CheckWaitReason;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Enums\RunSchedule;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginFinding;
use Domain\Plugins\Tests\Support\StagesPluginReleases;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\PrunesRecords;

#[TestSubject(PluginCheckRun::class)]
final class PluginCheckRunTest extends EngineTestCase
{
    use PrunesRecords;
    use StagesPluginReleases;

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private const string CHECKOUT = '01JCHECKOUTAAAAAAAAAAAAAAA';

    private const string CAPTURED = "head\tabc\nfile\tf00\t3\ta.php\nresult\tcaptured\n";

    public function test_a_run_ends_once_and_a_second_delivery_of_its_job_can_neither_claim_nor_end_it(): void
    {
        $run = $this->queuedRun();
        $claim = $run->claimFor(60)->get();

        $this->assertTrue($run->claimFor(60)->isEmpty());

        $report = new CheckReport(CheckRunState::Findings, [
            new ReportedFinding('line-width', 'a.php', 3),
        ], CheckCoverageData::from(['checked' => ['line-width']]));

        $this->assertTrue($this->seedAsCommand(fn (): bool => $run->endWith($claim, $this->snapshot(), $report)));
        $this->assertFalse($this->seedAsCommand(fn (): bool => $run->endWith($claim, $this->snapshot(), new CheckReport(CheckRunState::Passed, [], CheckCoverageData::from([])))));
        $this->assertFalse($this->seedAsCommand(static fn (): bool => $run->cancel()));

        $ended = $run->fresh();

        $this->assertSame(CheckRunState::Findings, $ended->state);
        $this->assertSame('abc', $ended->head);
        $this->assertSame($this->snapshot()->digest(), $ended->snapshot_digest);
        $this->assertSame(1, $ended->findings_count);
        $this->assertSame('line-width', $ended->findings()->sole()->rule);
    }

    public function test_an_expired_claim_is_taken_over_and_the_old_holder_cannot_end_the_run(): void
    {
        $run = $this->queuedRun();
        $old = $run->claimFor(60)->get();

        CarbonImmutable::setTestNow(CarbonImmutable::now()->addMinutes(2));

        $new = $run->claimFor(60)->get();

        $this->assertFalse($this->seedAsCommand(static fn (): bool => $run->failWith($old, 'timeout')));
        $this->assertTrue($this->seedAsCommand(static fn (): bool => $run->failWith($new, 'timeout')));
        $this->assertSame(CheckRunState::Failed, $run->fresh()->state);
    }

    public function test_each_batch_holds_the_run_longer_and_keeps_when_it_started_until_it_is_cancelled(): void
    {
        $this->freezeSecond();

        $run = $this->queuedRun();
        $claim = $run->claimFor(60)->get();
        $startedAt = $run->fresh()->startedAt()->get();

        $this->travel(50)->seconds();
        $this->assertTrue($run->advance($claim, 1000, 2001, 60));
        $this->travel(50)->seconds();

        $running = $run->fresh();

        $this->assertTrue($run->claimFor(60)->isEmpty());
        $this->assertSame([1000, 2001], [$running->files_checked, $running->files_total]);
        $this->assertTrue($startedAt->equalTo($running->startedAt()->get()));

        $this->assertFalse($run->advance('another', 2000, 2001, 60));

        $this->seedAsCommand(static fn (): bool => $running->cancel());

        $this->assertFalse($run->advance($claim, 2000, 2001, 60));
    }

    public function test_old_ended_runs_go_and_a_run_that_waits_and_the_newest_stay(): void
    {
        $waiting = $this->queuedRun();
        $choice = Plugin::query()->findOrFail($waiting->plugin_id)->projectPlugins()->firstOrFail();

        $ended = array_map(fn (): PluginCheckRun => $this->seedAsCommand(static function () use ($choice): PluginCheckRun {
            $run = PluginCheckRun::createFor($choice, 'actor-1', RunReach::Project);

            $run->failQueued('timeout');

            return $run;
        }), range(1, 4));

        $this->pruneKeeping(PluginCheckRun::KEPT, 1);

        $kept = PluginCheckRun::queryUnder(Plugin::query())->forChecks()->orderBy('id')->pluck('id')->all();

        $this->assertSame([$waiting->id, $ended[2]->id, $ended[3]->id], $kept);
    }

    public function test_the_changes_count_from_the_last_check_of_the_whole_project_that_ended_well(): void
    {
        $whole = $this->queuedRun();

        $this->seedAsCommand(fn (): bool => $whole->endWith($whole->claimFor(60)->get(), $this->snapshot(), CheckReport::withoutChanges()));

        $failed = $this->anotherRunOf($whole);

        $this->seedAsCommand(static fn (): bool => $failed->failQueued('timeout'));

        $this->assertSame($whole->refresh()->head, $this->anotherRunOf($whole)->lastWholeHead()->get());
        $this->assertTrue($whole->lastWholeHead()->isEmpty());
    }

    public function test_the_whole_project_is_checked_again_once_its_days_are_over(): void
    {
        $run = $this->queuedRun();
        $choices = Plugin::query()->findOrFail($run->plugin_id)->projectPlugins();
        $now = CarbonImmutable::now();

        $this->assertFalse($choices->clone()->withWholeRunDue($now->addDays(6))->exists());
        $this->assertTrue($choices->clone()->withWholeRunDue($now->addDays(8))->exists());

        $choices->clone()->update(['whole_runs' => RunSchedule::Never]);

        $this->assertFalse($choices->clone()->withWholeRunDue($now->addDays(8))->exists());
    }

    public function test_work_whose_release_was_revoked_cannot_publish_findings(): void
    {
        $run = $this->queuedRun();
        $claim = $run->claimFor(60)->get();

        $this->dispatch(new RevokePluginReleaseCommand($run->plugin_id, $run->release_id));

        $this->assertFalse($this->seedAsCommand(fn (): bool => $run->endWith($claim, $this->snapshot(), new CheckReport(CheckRunState::Findings, [], CheckCoverageData::from([])))));
        $this->assertSame(CheckRunState::Cancelled, $run->fresh()->state);
        $this->assertSame(0, $run->fresh()->findings_count);
        $this->assertDatabaseCount('plugin_findings', 0);
    }

    public function test_a_run_of_the_same_scope_marks_what_is_new_and_counts_what_is_gone_whatever_line_it_moved_to(): void
    {
        $first = $this->queuedRun();

        $this->endWithin($first, 'all', [['wide', 'a.php', 3], ['wide', 'a.php', 9], ['deep', 'b.php', 1]]);

        $this->assertFalse($first->fresh()->isCompared());

        $second = $this->anotherRunOf($first);

        $this->endWithin($second, 'all', [['wide', 'a.php', 40], ['narrow', 'c.php', 5]]);

        $this->assertSame([
            'deep' => 1,
            'wide' => 1,
        ], collect($second->fresh()->gone)->sortKeys()->all());

        $this->assertSame(['narrow'], $second->findings()->where('is_new', true)->pluck('rule')->all());
        $this->assertSame(['wide'], $second->findings()->where('is_new', false)->pluck('rule')->all());
    }

    public function test_a_run_of_another_scope_is_not_compared(): void
    {
        $first = $this->queuedRun();

        $this->endWithin($first, 'all', [['wide', 'a.php', 3]]);

        $second = $this->anotherRunOf($first);

        $this->endWithin($second, 'narrower', [['deep', 'a.php', 3]]);

        $this->assertFalse($second->fresh()->isCompared());
        $this->assertNull($second->findings()->sole()->is_new);
    }

    #[WritesRecords('findings as an older version kept them')]
    public function test_the_findings_a_run_held_as_one_text_become_rows_on_upgrade(): void
    {
        $run = $this->queuedRun();
        $without = $this->anotherRunOf($run);

        Schema::drop('plugin_findings');

        Schema::table('plugin_check_runs', static function (Blueprint $table): void {
            $table->dropColumn('findings_count');

            $table->json('findings')->nullable();
        });

        DB::table('plugin_check_runs')->where('id', $run->id)->update(['findings' => json_encode([
            [
                'rule' => 'line-width',
                'path' => 'domain/Plugins/src/A.php',
                'line' => 3,
                'text' => 'Too wide',
            ],
            [
                'rule' => 'line-width',
                'path' => 'a.php',
                'line' => 9,
            ],
        ])]);

        $migration = require base_path('domain/Plugins/database/migrations/2027_01_09_180000_create_plugin_findings_table.php');

        $migration->up();

        $findings = $run->findings()->orderBy('position')->get();

        $this->assertSame(2, $run->fresh()->findings_count);
        $this->assertSame(['domain/Plugins/src/A.php', 'a.php'], $findings->pluck('path')->all());
        $this->assertSame(['domain/Plugins', PluginFinding::NO_FOLDER], $findings->pluck('folder')->all());
        $this->assertSame(['Too wide', ''], $findings->pluck('text')->all());
        $this->assertSame(0, $without->fresh()->findings_count);
        $this->assertFalse(Schema::hasColumn('plugin_check_runs', 'findings'));
    }

    public function test_what_a_run_waits_for_gets_a_column_of_its_own_on_upgrade(): void
    {
        $waiting = $this->queuedRun();
        $cancelled = $this->anotherRunOf($waiting);
        $failed = $this->anotherRunOf($waiting);

        $migration = require base_path(
            'domain/Plugins/database/migrations/2027_02_08_100000_keep_what_a_check_waits_for.php',
        );

        $migration->down();

        $this->storeReason($waiting, 'queued', 'no-machine');
        $this->storeReason($cancelled, 'cancelled', 'files-requested');
        $this->storeReason($failed, 'failed', PluginCheckRun::GRANT_CHANGED);

        $migration->up();

        $this->assertSame([CheckWaitReason::Machine], [...$waiting->refresh()->waits_for]);
        $this->assertNull($waiting->reason);
        $this->assertTrue($cancelled->refresh()->waits_for->isEmpty());
        $this->assertNull($cancelled->reason);
        $this->assertTrue($failed->refresh()->waits_for->isEmpty());
        $this->assertSame(PluginCheckRun::GRANT_CHANGED, $failed->reason);
    }

    public function test_the_findings_of_a_run_go_with_it(): void
    {
        $run = $this->queuedRun();

        $run->addFindings([new ReportedFinding('line-width', 'a.php', 3)]);

        $this->seedAsCommand(static fn (): bool => $run->failQueued('timeout'));

        $another = $this->anotherRunOf($run);

        $this->seedAsCommand(static fn (): bool => $another->failQueued('timeout'));
        $this->anotherRunOf($run);

        $this->pruneKeeping(PluginCheckRun::KEPT, 1);

        $this->assertDatabaseCount('plugin_findings', 0);
    }

    /**
     * @return CheckoutSnapshot
     */
    private function snapshot(): CheckoutSnapshot
    {
        return CheckoutSnapshot::fromPrinted('folder', self::CAPTURED);
    }

    /**
     * Ends the run with the findings of a check that read the scope.
     *
     * @param  PluginCheckRun  $run
     * @param  string  $scope
     * @param  list<array{string, string, int}>  $findings  the rule, the path and the line of each
     */
    private function endWithin(PluginCheckRun $run, string $scope, array $findings): void
    {
        $reported = array_map(
            static fn (array $finding): ReportedFinding => new ReportedFinding(...$finding),
            $findings,
        );

        $report = new CheckReport(CheckRunState::Findings, $reported, CheckCoverageData::from([]), new Some($scope));

        $this->assertTrue($this->seedAsCommand(fn (): bool => $run->endWith($run->claimFor(60)->get(), $this->snapshot(), $report)));
    }

    /**
     * Stores the state and the reason of a run as the version before it did.
     */
    #[WritesRecords('a reason as an older version kept it')]
    private function storeReason(PluginCheckRun $run, string $state, string $reason): void
    {
        DB::table('plugin_check_runs')->where('id', $run->id)->update([
            'state' => $state,
            'reason' => $reason,
        ]);
    }

    /**
     * A second run queued for the choice the run was queued for.
     */
    private function anotherRunOf(PluginCheckRun $run): PluginCheckRun
    {
        $choice = Plugin::query()->findOrFail($run->plugin_id)->projectPlugins()->firstOrFail();

        return $this->seedAsCommand(
            static fn (): PluginCheckRun => PluginCheckRun::createFor($choice, $run->actor_id, RunReach::Project),
        );
    }

    /**
     * A run queued for the shipped plugin, switched on by an owner for the project in its checkout.
     */
    private function queuedRun(): PluginCheckRun
    {
        $owner = $this->actingOwner();

        $projects = $this->createStub(ProjectsApi::class);

        $projects->method('findMany')->willReturn(new Collection([$this->createStub(ProjectContract::class)]));
        $projects->method('exists')->willReturn(true);

        $this->app->instance(ProjectsApi::class, $projects);

        $release = $this->stageLineCounter();

        $this->dispatch(new ApprovePluginReleaseCommand($release->pluginId, $release->id, $release->digest));
        $this->dispatch(new SwitchPluginOnCommand($release->pluginId, $release->id, self::PROJECT, 0, new Some(self::CHECKOUT)));

        $choice = Plugin::query()->findOrFail($release->pluginId)->projectPlugins()->firstOrFail();

        return $this->seedAsCommand(
            static fn (): PluginCheckRun => PluginCheckRun::createFor($choice, $owner->actorId(), RunReach::Project),
        );
    }
}
