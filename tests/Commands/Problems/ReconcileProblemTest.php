<?php

declare(strict_types=1);

namespace Tests\Commands\Problems;

use App\Models\Problems\Problem;
use App\Models\Problems\ProblemChange;
use App\Problems\Commands\ReconcileProblem\ReconcileProblemCommand;
use App\Problems\Enums\ProblemStatus;
use App\Problems\Enums\ProblemType;
use App\Problems\ProblemScanContext;
use App\Problems\Values\InstallationProblemSnapshot;
use App\Problems\Values\ProblemSubject;
use Carbon\CarbonImmutable;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * One subject's occurrence follows its source: a given-up service opens one, the same evidence again changes
 * nothing, a changed reason changes its fingerprint and version but keeps its first time, a healthy service clears it,
 * a recurrence opens a new one, and an unavailable snapshot keeps what was recorded (stories 'Refresh preserves its
 * identity and since time', 'An owner sees a recovered problem return', 'An updater retry budget resets').
 */
#[TestsCommand(ReconcileProblemCommand::class)]
final class ReconcileProblemTest extends TestCase
{
    use RefreshHookDatabase;

    private const string SERVICE = 'scheduler';

    public function test_a_given_up_service_opens_one_occurrence_and_the_same_evidence_changes_nothing(): void
    {
        $this->reconcile($this->snapshot($this->failing(exitStatus: 1)));
        $opened = $this->active();
        $changes = ProblemChange::latestSequence();

        $this->reconcile($this->snapshot($this->failing(exitStatus: 1), observedAt: '2026-11-28T15:00:30Z'));

        $this->assertSame(
            [1, ProblemStatus::Open, '14:40'],
            [$opened->version, $opened->status, $opened->since->format('H:i')],
        );
        $this->assertSame([$opened->id, 1], [$this->active()->id, $this->active()->version]);
        $this->assertSame($changes, ProblemChange::latestSequence());
    }

    public function test_a_changed_reason_changes_the_fingerprint_and_version_and_keeps_the_first_time(): void
    {
        $this->reconcile($this->snapshot($this->failing(exitStatus: 1)));
        $opened = $this->active();

        $this->reconcile($this->snapshot($this->failing(exitStatus: 2, since: '2026-11-28T14:50:00Z')));
        $changed = $this->active();

        $this->assertSame($opened->id, $changed->id);
        $this->assertNotSame($opened->fingerprint, $changed->fingerprint);
        $this->assertSame([2, '14:40'], [$changed->version, $changed->since->format('H:i')]);
    }

    public function test_a_healthy_service_clears_it_and_a_recurrence_opens_a_new_one(): void
    {
        $this->reconcile($this->snapshot($this->failing(exitStatus: 1)));
        $first = $this->active();

        $this->reconcile($this->snapshot(['name' => self::SERVICE, 'type' => 'service', 'state' => 'healthy']));
        $cleared = Problem::query()->findOrFail($first->id);
        $this->reconcile($this->snapshot($this->failing(exitStatus: 1, since: '2026-11-28T15:00:00Z')));
        $again = $this->active();

        $this->assertSame(
            [ProblemStatus::Cleared, 'The updater found it running again.', null],
            [$cleared->status, $cleared->closed_reason, $cleared->active_key],
        );
        $this->assertNotSame($first->id, $again->id);
        $this->assertSame('15:00', $again->since->format('H:i'));
    }

    public function test_an_unavailable_snapshot_or_a_service_still_being_tried_keeps_the_occurrence(): void
    {
        $this->reconcile($this->snapshot($this->failing(exitStatus: 1)));
        $opened = $this->active();

        $this->reconcile(InstallationProblemSnapshot::unavailable());
        $this->reconcile($this->snapshot($this->failing(exitStatus: 1, attempts: 0, isExhausted: false)));

        $this->assertSame([$opened->id, 1, ProblemStatus::Open], [
            $this->active()->id,
            $this->active()->version,
            $this->active()->status,
        ]);
    }

    private function reconcile(InstallationProblemSnapshot $snapshot): void
    {
        $scan = new ProblemScanContext(CarbonImmutable::parse('2026-11-28T15:01:00Z'), null, $snapshot);

        $this->journal->asSystem(new ReconcileProblemCommand(
            new ProblemSubject(ProblemType::InstallationService, self::SERVICE),
            $scan,
        ));
    }

    private function active(): Problem
    {
        return Problem::query()->activeFor(new ProblemSubject(ProblemType::InstallationService, self::SERVICE))
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $service
     */
    private function snapshot(array $service, string $observedAt = '2026-11-28T15:00:00Z'): InstallationProblemSnapshot
    {
        $bytes = json_encode(['version' => 1, 'observedAt' => $observedAt, 'services' => [$service]]);

        return InstallationProblemSnapshot::decode((string) $bytes, CarbonImmutable::parse('2026-11-28T15:01:00Z'));
    }

    /**
     * @return array<string, mixed>
     */
    private function failing(
        int $exitStatus,
        string $since = '2026-11-28T14:40:00Z',
        int $attempts = 5,
        bool $isExhausted = true,
    ): array {
        return [
            'name' => self::SERVICE, 'type' => 'service', 'state' => 'failing', 'code' => 'stopped', 'since' => $since,
            'attempts' => $attempts, 'exhausted' => $isExhausted, 'detail' => ['exitStatus' => $exitStatus],
        ];
    }
}
