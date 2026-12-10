<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Commands;

use App\Installation\Dtos\InstallationProblemSnapshot;
use Carbon\CarbonImmutable;
use Domain\Problems\Commands\ReconcileProblem\ReconcileProblemCommand;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Enums\ProblemStatus;
use Domain\Problems\Enums\ProblemType;
use Domain\Problems\Models\Problem;
use Domain\Problems\Models\ProblemChange;
use Domain\Problems\Support\InstallationProblemScanner;
use Domain\Problems\Support\ProblemScanContext;
use Domain\Problems\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * One subject's occurrence follows its source.
 */
#[TestsCommand(ReconcileProblemCommand::class)]
final class ReconcileProblemTest extends TestCase
{
    use RefreshHookDatabase;

    private const string SERVICE = 'scheduler';

    protected function setUp(): void
    {
        parent::setUp();

        // A journal's problems are its owner's; a changed problem notifies the owner's pages.
        $this->journal->owner();
    }

    public function test_a_given_up_service_opens_one_occurrence_and_the_same_evidence_changes_nothing(): void
    {
        $this->reconcile($this->snapshot($this->failing(exitStatus: 1)));
        $opened = $this->active();
        $changes = (int) ProblemChange::query()->max('sequence');

        $this->reconcile($this->snapshot($this->failing(exitStatus: 1), observedAt: '2026-11-28T15:00:30Z'));

        $this->assertSame(
            [1, ProblemStatus::Open, '14:40'],
            [$opened->version, $opened->status, $opened->since->format('H:i')],
        );
        $this->assertSame([$opened->id, 1], [$this->active()->id, $this->active()->version]);
        $this->assertSame($changes, (int) ProblemChange::query()->max('sequence'));
    }

    public function test_a_changed_reason_changes_the_digest_and_version_and_keeps_the_first_time(): void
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
            [ProblemStatus::Cleared, InstallationProblemScanner::RUNNING_AGAIN, null],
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
        $scan = ProblemScanContext::at(CarbonImmutable::parse('2026-11-28T15:01:00Z'), $snapshot);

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
