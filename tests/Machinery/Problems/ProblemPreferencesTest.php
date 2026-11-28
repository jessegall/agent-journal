<?php

declare(strict_types=1);

namespace Tests\Machinery\Problems;

use App\Access\Contracts\JournalAdmission;
use App\Models\Problems\Problem;
use App\Models\Problems\ProblemAutoFix;
use App\Problems\Enums\ProblemReason;
use App\Problems\Enums\ProblemRepairTrigger;
use App\Problems\Enums\ProblemSeverity;
use App\Problems\Enums\ProblemType;
use App\Problems\Exceptions\ProblemRefused;
use App\Problems\ProblemPreferences;
use App\Problems\Values\ProblemObservation;
use App\Problems\Values\ProblemRepairIntent;
use App\Problems\Values\ProblemSubject;
use App\Problems\Values\ProblemVersion;
use App\Settings\Commands\SetBooleanSetting\SetBooleanSettingCommand;
use App\Settings\Values\SettingReference;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner's choices decide what the journal may repair: the switch starts on, an ignore always wins and holds only
 * while the fingerprint it was made on stays, a rule fixes its type with the switch off, and the owner's own Fix
 * needs only that the problem is not hidden (stories 'An owner ignores a warning', 'A diagnostic changes on an
 * ignored warning', 'A diagnostic repeats with a new timestamp', 'A first-time owner encounters an eligible fault').
 */
#[TestsMachinery(ProblemPreferences::class)]
final class ProblemPreferencesTest extends TestCase
{
    use RefreshHookDatabase;

    private const string HOST = '01JHOST0000000000000000001';

    private ActorReference $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        $this->owner = $this->app->make(JournalAdmission::class)->owner();
    }

    public function test_a_first_time_owner_has_the_switch_on_so_a_fault_is_fixed_without_asking(): void
    {
        $problem = Problem::create($this->observation());

        $this->assertTrue($this->preferences()->allowsAutomaticRepair($problem));
    }

    public function test_with_the_switch_off_only_a_rule_for_the_type_allows_it(): void
    {
        $setting = new SettingReference('Core', 'fix_known_problems');
        $this->journal->asOwner(new SetBooleanSettingCommand($setting, false, 0));
        $problem = Problem::create($this->observation());
        $before = $this->preferences()->allowsAutomaticRepair($problem);

        $this->preferences()->enable($this->owner, ProblemType::HostRelease);
        $this->preferences()->enable($this->owner, ProblemType::HostRelease);

        $this->assertFalse($before);
        $this->assertTrue($this->preferences()->allowsAutomaticRepair($problem));
        $this->assertSame(1, ProblemAutoFix::query()->byActor($this->owner)->count());
    }

    public function test_an_ignore_wins_until_the_fingerprint_changes_and_survives_a_repeat(): void
    {
        $problem = Problem::create($this->observation());
        $this->preferences()->ignore($this->owner, new ProblemVersion($problem->id, $problem->version));
        $ignored = $this->preferences()->isIgnored($problem, $this->owner);
        $ownFix = $this->preferences()->allowsClaim($problem, $this->intent($problem, ProblemRepairTrigger::Owner));

        $problem->recordObservation($this->observation(since: '2026-11-28 16:00:00'));
        $afterRepeat = $this->preferences()->isIgnored($problem, $this->owner);
        $problem->recordObservation($this->observation(release: '6.3.0'));

        $this->assertSame([true, false, true], [$ignored, $ownFix, $afterRepeat]);
        $this->assertFalse($this->preferences()->isIgnored($problem, $this->owner));
        $this->assertTrue($this->preferences()->allowsAutomaticRepair($problem));
    }

    public function test_show_and_show_all_remove_only_this_owners_ignores(): void
    {
        $first = Problem::create($this->observation());
        $second = Problem::create($this->observation(host: '01JHOST0000000000000000002'));
        $other = ActorReference::forUser('01JOTHER000000000000000001');
        $this->preferences()->ignore($this->owner, new ProblemVersion($first->id, $first->version));
        $this->preferences()->ignore($this->owner, new ProblemVersion($second->id, $second->version));
        $this->preferences()->ignore($other, new ProblemVersion($first->id, $first->version));

        $this->preferences()->show($this->owner, new ProblemVersion($first->id, $first->version));
        $shownOne = [
            $this->preferences()->isIgnored($first, $this->owner),
            $this->preferences()->isIgnored($second, $this->owner),
        ];
        $this->preferences()->showAll($this->owner);

        $this->assertSame([false, true], $shownOne);
        $this->assertFalse($this->preferences()->isIgnored($second, $this->owner));
        $this->assertTrue($this->preferences()->isIgnored($first, $other));
    }

    public function test_a_stale_version_is_refused_and_a_hidden_problem_may_not_be_fixed(): void
    {
        $problem = Problem::create($this->observation());
        $problem->recordObservation($this->observation(release: '6.3.0'));

        $this->assertThrows(
            fn () => $this->preferences()->ignore($this->owner, new ProblemVersion($problem->id, 1)),
            ProblemRefused::class,
        );

        $this->preferences()->ignore($this->owner, new ProblemVersion($problem->id, $problem->version));
        $this->assertThrows(fn () => $this->preferences()->assertMayFix($problem), ProblemRefused::class);
    }

    private function preferences(): ProblemPreferences
    {
        return $this->app->make(ProblemPreferences::class);
    }

    private function intent(Problem $problem, ProblemRepairTrigger $trigger): ProblemRepairIntent
    {
        return new ProblemRepairIntent('key-1', $problem->fingerprint, $trigger);
    }

    private function observation(
        string $host = self::HOST,
        string $since = '2026-11-28 15:00:00',
        string $release = '6.2.0',
    ): ProblemObservation {
        return new ProblemObservation(
            new ProblemSubject(ProblemType::HostRelease, $host),
            ProblemSeverity::Warning,
            'Host mac-1.home',
            CarbonImmutable::parse($since),
            'The host mac-1.home runs release 6.1.4',
            ProblemReason::ReleaseMismatch,
            "It runs release 6.1.4; the journal publishes {$release}.",
            'Fix asks the host to upgrade itself while it has no running work.',
            null,
            $release,
        );
    }
}
