<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Machinery;

use App\Actors\ActorReference;
use Carbon\CarbonImmutable;
use Domain\Problems\Data\ProblemObservation;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Dtos\ProblemTransition;
use Domain\Problems\Enums\ProblemReason;
use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\Enums\ProblemStatus;
use Domain\Problems\Enums\ProblemTransitionType;
use Domain\Problems\Enums\ProblemType;
use Domain\Problems\Exceptions\ProblemRefused;
use Domain\Problems\Models\Problem;
use Domain\Problems\Models\ProblemChange;
use Domain\Problems\Models\ProblemIgnore;
use Domain\Problems\Resolvers\ProblemResolver;
use Domain\Problems\Tests\TestCase;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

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

    public function test_a_second_open_for_one_active_key_is_refused_by_the_key(): void
    {
        Problem::create($this->observation());

        $this->expectException(UniqueConstraintViolationException::class);

        Problem::create($this->observation(reason: 'Its last call timed out.'));
    }

    public function test_a_repeated_observation_changes_nothing_and_a_changed_one_advances_the_version(): void
    {
        $problem = Problem::create($this->observation());

        $problem->recordObservation($this->observation(since: '2026-11-28 15:40:00'));
        $this->assertSame(1, $problem->version);

        $problem->recordObservation($this->observation(reason: 'Its last call timed out.'));
        $this->assertSame(2, Problem::query()->findOrFail($problem->id)->version);
    }

    public function test_a_cleared_subject_opens_a_new_occurrence_with_its_since(): void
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

    public function test_the_finders_read_the_record_under_a_lock(): void
    {
        $problem = Problem::create($this->observation());
        $subject = new ProblemSubject(ProblemType::InstallationService, self::HOST);

        [$byId, $active, $none] = DB::transaction(fn () => [
            Problem::locked()->findOrFail($problem->id),
            ProblemResolver::active($subject)->locked()->optional()->resolve()->getOrElse(null),
            ProblemResolver::active(new ProblemSubject(ProblemType::InstallationService, '01JHOST0000000000000000002'))->locked()->optional()->resolve()->getOrElse(null),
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

    public function test_an_ignore_belongs_to_its_owner(): void
    {
        $problem = Problem::create($this->observation());
        $owner = ActorReference::forUser('01JOWNER000000000000000001');

        $ignore = $problem->createProblemIgnore($owner);

        $ignores = ProblemIgnore::query()->byActor($owner)->forProblem($problem)->pluck('id')->all();
        $this->assertSame([$ignore->id], $ignores);
        $this->assertSame($problem->fingerprint, $ignore->fingerprint);

        $problem->deleteProblemIgnore($ignore->id);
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
