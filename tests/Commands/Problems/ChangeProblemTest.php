<?php

declare(strict_types=1);

namespace Tests\Commands\Problems;

use App\Access\Contracts\JournalAdmission;
use App\Exceptions\ActorNotAllowed;
use App\Hosts\Commands\NotifyHostInventory\NotifyHostInventoryCommand;
use App\Hosts\Protocol\Payloads\HostInventoryPayload;
use App\Models\Problems\Problem;
use App\Models\Problems\ProblemAutoFix;
use App\Problems\Commands\ChangeProblem\ChangeProblemCommand;
use App\Problems\Commands\ReconcileProblem\ReconcileProblemCommand;
use App\Problems\Enums\ProblemBulkAction;
use App\Problems\Enums\ProblemRepairTrigger;
use App\Problems\Enums\ProblemRowActionType;
use App\Problems\Enums\ProblemStatus;
use App\Problems\Enums\ProblemType;
use App\Problems\Exceptions\ProblemRefused;
use App\Problems\ProblemPreferences;
use App\Problems\ProblemScanContext;
use App\Problems\Values\InstallationProblemSnapshot;
use App\Problems\Values\ProblemRowAction;
use App\Problems\Values\ProblemSubject;
use App\Problems\Values\ProblemVersion;
use App\Settings\Commands\SetBooleanSetting\SetBooleanSettingCommand;
use App\Settings\Values\SettingReference;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Hosts\TestEnrolledHost;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestIds;
use Tests\TestCase;

/**
 * The owner's actions on the problems they saw: Fix places one upgrade, the same request again changes nothing, a
 * stale version is refused, Ignore and Show hide and show, Auto-fix writes the rule and retries the confirmed problem
 * once, and Fix all queues only the unhidden problems the journal can fix now (stories 'An owner fixes all across
 * several sources', 'An owner turns on an auto-fix rule', 'Two tabs act on different versions', 'An attacker replays
 * an owner action for another occurrence').
 */
#[TestsCommand(ChangeProblemCommand::class)]
final class ChangeProblemTest extends TestCase
{
    use RefreshHookDatabase;

    private const string RELEASE = '6.2.0';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->publishRelease(self::RELEASE);
        $this->journal->asOwner(new SetBooleanSettingCommand(
            new SettingReference('Core', 'fix_known_problems'),
            false,
            0,
        ));

        foreach (['Mac', 'Box', 'Pi'] as $host) {
            $this->journal->enrollHost($host, [base_path()]);
            $this->runsRelease($host, '6.1.4');
        }
    }

    public function test_fix_places_one_upgrade_and_the_same_request_again_changes_nothing(): void
    {
        $problem = $this->open('Mac');
        $fix = $this->row(ProblemRowActionType::Fix, $problem);

        $this->journal->run($fix, 'fix-mac');
        $this->journal->run($fix, 'fix-mac');

        $this->assertSame(ProblemStatus::Fixing, Problem::query()->findOrFail($problem->id)->status);
        $this->assertCount(1, $this->journal->hostInstructionsOn('Mac'));
    }

    public function test_a_stale_version_is_refused_and_changes_nothing(): void
    {
        $problem = $this->open('Mac');
        $stale = new ChangeProblemCommand(new ProblemRowAction(
            ProblemRowActionType::Ignore,
            new ProblemVersion($problem->id, $problem->version - 1),
        ));

        $this->journal->assertRefused(ProblemRefused::class, fn () => $this->journal->asOwner($stale));
        $this->assertFalse($this->preferences()->isIgnored($problem, $this->owner()));
    }

    public function test_ignore_hides_it_and_show_brings_it_back(): void
    {
        $problem = $this->open('Mac');

        $this->journal->asOwner($this->row(ProblemRowActionType::Ignore, $problem));
        $hidden = $this->preferences()->isIgnored($problem, $this->owner());
        $this->journal->asOwner($this->row(ProblemRowActionType::Show, $problem));

        $this->assertTrue($hidden);
        $this->assertFalse($this->preferences()->isIgnored($problem, $this->owner()));
    }

    public function test_auto_fix_writes_the_rule_and_queues_the_confirmed_problem_for_the_owner(): void
    {
        $problem = $this->open('Mac');
        $other = $this->open('Box');

        $this->journal->asOwner($this->row(ProblemRowActionType::AutoFix, $problem));

        $confirmed = Problem::query()->findOrFail($problem->id);
        $this->assertSame(
            [ProblemStatus::Queued, ProblemRepairTrigger::Owner],
            [$confirmed->status, $confirmed->queued_trigger],
        );
        $this->assertSame(ProblemStatus::Open, Problem::query()->findOrFail($other->id)->status);
        $rules = ProblemAutoFix::query()->byActor($this->owner())->forType(ProblemType::HostRelease)->count();
        $this->assertSame(1, $rules);
    }

    public function test_fix_all_queues_only_the_unhidden_problems_the_journal_can_fix_now(): void
    {
        $mac = $this->open('Mac');
        $box = $this->open('Box');
        $pi = $this->open('Pi');
        $this->preferences()->ignore($this->owner(), new ProblemVersion($box->id, $box->version));
        $this->journal->host('Pi', fn (TestEnrolledHost $host) => $host->openProcess('shell'));

        $this->journal->asOwner(new ChangeProblemCommand(ProblemBulkAction::FixAll));

        $this->assertSame(
            [ProblemStatus::Queued, ProblemStatus::Open, ProblemStatus::Open],
            [
                Problem::query()->findOrFail($mac->id)->status,
                Problem::query()->findOrFail($box->id)->status,
                Problem::query()->findOrFail($pi->id)->status,
            ],
        );
    }

    public function test_show_all_shows_every_hidden_problem_again(): void
    {
        $mac = $this->open('Mac');
        $box = $this->open('Box');
        $this->journal->asOwner($this->row(ProblemRowActionType::Ignore, $mac));
        $this->journal->asOwner($this->row(ProblemRowActionType::Ignore, $box));

        $this->journal->asOwner(new ChangeProblemCommand(ProblemBulkAction::ShowAll));

        $this->assertFalse($this->preferences()->isIgnored($mac, $this->owner()));
        $this->assertFalse($this->preferences()->isIgnored($box, $this->owner()));
    }

    public function test_another_user_is_refused_by_the_owner_only_policy(): void
    {
        $problem = $this->open('Mac');
        $ignore = $this->row(ProblemRowActionType::Ignore, $problem);
        $this->journal->actAsUserId(TestIds::of(8));

        $this->expectException(ActorNotAllowed::class);

        $this->journal->run($ignore);
    }

    private function row(ProblemRowActionType $action, Problem $problem): ChangeProblemCommand
    {
        $current = Problem::query()->findOrFail($problem->id);
        $version = new ProblemVersion($current->id, $current->version);

        return new ChangeProblemCommand(new ProblemRowAction($action, $version));
    }

    private function open(string $host): Problem
    {
        $subject = new ProblemSubject(ProblemType::HostRelease, $this->journal->hostCalled($host)->hostId);
        $snapshot = InstallationProblemSnapshot::unavailable();

        $this->journal->asSystem(new ReconcileProblemCommand(
            $subject,
            new ProblemScanContext(CarbonImmutable::now(), self::RELEASE, $snapshot),
        ));

        return Problem::query()->activeFor($subject)->firstOrFail();
    }

    private function runsRelease(string $host, string $release): void
    {
        $this->journal->asSystem(new NotifyHostInventoryCommand(
            $this->journal->hostCalled($host)->hostId,
            HostInventoryPayload::from([
                'protocol' => 1,
                'release' => $release,
                'capabilities' => [],
                'processes' => [],
            ]),
        ));
    }

    private function preferences(): ProblemPreferences
    {
        return $this->app->make(ProblemPreferences::class);
    }

    private function owner(): ActorReference
    {
        return $this->app->make(JournalAdmission::class)->owner();
    }
}
