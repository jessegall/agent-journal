<?php

declare(strict_types=1);

namespace Tests\Machinery\Problems;

use App\Models\Problems\Problem;
use App\Models\Problems\ProblemAutoFix;
use App\Models\Problems\ProblemChange;
use App\Models\Problems\ProblemIgnore;
use App\Problems\Enums\ProblemReason;
use App\Problems\Enums\ProblemRepairTrigger;
use App\Problems\Enums\ProblemSeverity;
use App\Problems\Enums\ProblemStatus;
use App\Problems\Enums\ProblemTransitionType;
use App\Problems\Enums\ProblemType;
use App\Problems\Exceptions\ProblemRefused;
use App\Problems\Values\ProblemObservation;
use App\Problems\Values\ProblemSubject;
use App\Problems\Values\ProblemTransition;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Each problem model is made by its own constructor and read through its named scopes: one active occurrence per
 * subject, a version that grows with every change, a recovered subject that opens a new occurrence, and owner
 * preferences that name the fingerprint they were made on.
 */
#[TestsMachinery(Problem::class)]
final class ProblemModelsTest extends TestCase
{
    use RefreshHookDatabase;

    private const string HOST = '01JHOST0000000000000000001';

    public function test_a_new_problem_opens_at_version_one_with_its_digest(): void
    {
        $observation = $this->observation();

        $problem = Problem::create($observation);
        $read = Problem::query()->findOrFail($problem->id);

        $this->assertSame(
            [$observation->subject->key(), ProblemStatus::Open, 1, $observation->digest(), '15:13'],
            [$read->active_key, $read->status, $read->version, $read->fingerprint, $read->since->format('H:i')],
        );
        $this->assertSame($observation->digest(), $read->observation->digest());
    }

    public function test_two_opens_for_one_active_key_keep_one_row(): void
    {
        $first = Problem::create($this->observation());
        $second = Problem::create($this->observation(reason: 'Its last call timed out.'));

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Problem::query()->active()->count());
    }

    public function test_a_repeated_observation_changes_nothing_and_a_changed_one_advances_the_version(): void
    {
        $problem = Problem::create($this->observation());

        $problem->recordObservation($this->observation(since: '2026-11-28 15:40:00'));
        $this->assertSame(1, $problem->version);

        $problem->recordObservation($this->observation(reason: 'Its last call timed out.'));
        $this->assertSame(2, Problem::query()->findOrFail($problem->id)->version);
    }

    public function test_a_cleared_subject_opens_a_new_occurrence_with_its_own_since(): void
    {
        $old = Problem::create($this->observation());
        $old->close(ProblemStatus::Cleared, 'it reached the journal again', CarbonImmutable::parse('2026-11-28 15:32'));

        $new = Problem::create($this->observation(since: '2026-11-28 16:05:00'));

        $this->assertNotSame($old->id, $new->id);
        $this->assertSame(
            [null, ProblemStatus::Cleared, '16:05'],
            [Problem::query()->findOrFail($old->id)->active_key, $old->status, $new->since->format('H:i')],
        );
        $this->assertSame(
            [$old->id],
            Problem::query()->closedAs(ProblemStatus::Cleared)->latestClosedFirst()->pluck('id')->all(),
        );
    }

    public function test_an_action_on_an_older_version_or_a_closed_problem_is_refused(): void
    {
        $problem = Problem::create($this->observation());
        $problem->recordObservation($this->observation(reason: 'Its last call timed out.'));

        $this->expectExceptionObject(ProblemRefused::changed());

        $problem->assertCurrent(1);
    }

    public function test_a_repair_is_found_by_its_instruction_and_matches_only_its_host_and_release(): void
    {
        $problem = Problem::create($this->observation(type: ProblemType::InstallationService, release: '6.2.0'));
        $instruction = '01JINSTRUCTION000000000001';

        $problem->beginRepair('key-1', $instruction, '6.2.0', ProblemRepairTrigger::Owner, CarbonImmutable::now());

        $found = DB::transaction(fn () => Problem::findLockedByInstruction($instruction));
        $this->assertSame($problem->id, $found?->id);
        $this->assertTrue($found->matchesRepair(self::HOST, '6.2.0'));
        $this->assertFalse($found->matchesRepair(self::HOST, '6.3.0'));
        $this->assertFalse($found->canFixAutomatically());

        $found->failRepair('The host refused the upgrade.');
        $this->assertFalse($found->canFixAutomatically());
    }

    public function test_the_lock_helpers_read_the_row_under_a_lock(): void
    {
        $problem = Problem::create($this->observation());
        $subject = new ProblemSubject(ProblemType::InstallationService, self::HOST);

        [$byId, $active, $none] = DB::transaction(fn () => [
            Problem::findLockedById($problem->id),
            Problem::findLockedActive($subject),
            Problem::findLockedActive(new ProblemSubject(ProblemType::InstallationService, '01JHOST0000000000000000002')),
        ]);

        $this->assertSame([$problem->id, $problem->id, null], [$byId->id, $active?->id, $none]);
    }

    public function test_a_handoff_is_replayed_by_its_key_or_its_starting_version(): void
    {
        $problem = Problem::create($this->observation());
        $agent = ActorReference::forAgent('01JAGENT000000000000000001');

        $problem->handOff($agent, '01JINBOX000000000000000001', 'request-1');

        $inbox = '01JINBOX000000000000000001';
        $this->assertSame($inbox, $problem->handoffInboxFor('request-1', 99));
        $this->assertSame($inbox, $problem->handoffInboxFor('request-2', 1));
        $this->assertNull($problem->handoffInboxFor('request-2', 2));
    }

    public function test_an_ignore_and_an_auto_fix_rule_belong_to_their_owner(): void
    {
        $problem = Problem::create($this->observation());
        $owner = ActorReference::forUser('01JOWNER000000000000000001');

        $ignore = ProblemIgnore::create($problem, $owner);
        $rule = ProblemAutoFix::create($owner, ProblemType::InstallationService);

        $ignores = ProblemIgnore::query()->byActor($owner)->forProblem($problem)->pluck('id')->all();
        $rules = ProblemAutoFix::query()->byActor($owner)->forType(ProblemType::InstallationService)->pluck('id')->all();
        $this->assertSame([$ignore->id], $ignores);
        $this->assertSame($problem->fingerprint, $ignore->fingerprint);
        $this->assertSame([$rule->id], $rules);

        $ignore->show();
        $this->assertSame(0, ProblemIgnore::query()->byActor($owner)->count());
    }

    public function test_changes_are_read_after_their_cursor_in_order(): void
    {
        $problem = '01JPROBLEM0000000000000001';
        ProblemChange::create(1, new ProblemTransition($problem, ProblemTransitionType::New, 'mac-1.home fails'));
        ProblemChange::create(2, new ProblemTransition(null, ProblemTransitionType::Preferences, ''));
        ProblemChange::create(3, new ProblemTransition($problem, ProblemTransitionType::Cleared, 'mac-1.home is back'));

        $this->assertSame([2, 3], ProblemChange::query()->afterSequence(1)->pluck('sequence')->all());
    }

    private function observation(
        ProblemType $type = ProblemType::InstallationService,
        string $since = '2026-11-28 15:13:00',
        string $reason = 'Its last call was refused.',
        string|null $release = null,
    ): ProblemObservation {
        return new ProblemObservation(
            new ProblemSubject($type, self::HOST),
            ProblemSeverity::Error,
            'Host mac-1.home',
            CarbonImmutable::parse($since),
            'The host mac-1.home has failed to reach the journal',
            $type === ProblemType::InstallationService ? ProblemReason::ReleaseMismatch : ProblemReason::CallRefused,
            $reason,
            'Check that the machine is awake and online.',
            null,
            $release,
        );
    }
}
