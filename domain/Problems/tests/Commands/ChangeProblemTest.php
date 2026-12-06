<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Commands;

use App\Actors\ActorReference;
use App\Installation\Dtos\InstallationProblemSnapshot;
use Carbon\CarbonImmutable;
use Domain\Problems\Commands\ChangeProblem\ChangeProblemCommand;
use Domain\Problems\Commands\ReconcileProblem\ReconcileProblemCommand;
use Domain\Problems\Data\ProblemObservation;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Dtos\ProblemItemAction;
use Domain\Problems\Dtos\ProblemVersion;
use Domain\Problems\Enums\ProblemBulkAction;
use Domain\Problems\Enums\ProblemItemActionType;
use Domain\Problems\Enums\ProblemReason;
use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\Enums\ProblemType;
use Domain\Problems\Exceptions\ProblemRefused;
use Domain\Problems\Models\Problem;
use Domain\Problems\Models\ProblemIgnore;
use Domain\Problems\Support\ProblemScanContext;
use Domain\Problems\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;

/**
 * The owner hides a problem at the version they saw and shows it again, one by one or all at once; a version the
 * owner did not see is refused.
 */
#[TestsCommand(ChangeProblemCommand::class)]
final class ChangeProblemTest extends TestCase
{
    use RefreshHookDatabase;

    private const string SERVICE = 'scheduler';

    private const string HOST = '01JHOST0000000000000000001';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        $this->reconcile($this->snapshot($this->failing(exitStatus: 1)));
    }

    public function test_a_problem_is_hidden_and_shown_again(): void
    {
        $this->journal->asOwner($this->recordChange(ProblemItemActionType::Ignore, $this->active()->version));
        $isHidden = $this->isIgnored($this->active(), $this->journal->actorCalled('Owner'));

        $this->journal->asOwner($this->recordChange(ProblemItemActionType::Show, $this->active()->version));

        $this->assertTrue($isHidden);
        $this->assertFalse($this->isIgnored($this->active(), $this->journal->actorCalled('Owner')));
    }

    public function test_showing_all_shows_every_hidden_problem(): void
    {
        $this->journal->asOwner($this->recordChange(ProblemItemActionType::Ignore, $this->active()->version));

        $this->journal->asOwner(new ChangeProblemCommand(ProblemBulkAction::ShowAll));

        $this->assertFalse($this->isIgnored($this->active(), $this->journal->actorCalled('Owner')));
    }

    public function test_a_version_the_owner_did_not_see_is_refused(): void
    {
        $stale = $this->active()->version + 1;
        $hideStale = fn () => $this->journal->asOwner($this->recordChange(ProblemItemActionType::Ignore, $stale));

        $this->assertThrows($hideStale, ProblemRefused::class);
        $this->assertFalse($this->isIgnored($this->active(), $this->journal->actorCalled('Owner')));
    }

    public function test_an_ignore_wins_until_the_digest_changes_and_survives_a_repeat(): void
    {
        $owner = $this->journal->actorCalled('Owner');
        $problem = Problem::create($this->observation());
        $this->change(ProblemItemActionType::Ignore, $problem);
        $ignored = $this->isIgnored($problem, $owner);

        $problem->recordObservation($this->observation(since: '2026-11-28 16:00:00'));
        $afterRepeat = $this->isIgnored($problem, $owner);
        $problem->recordObservation($this->observation(release: '6.3.0'));

        $this->assertSame([true, true], [$ignored, $afterRepeat]);
        $this->assertFalse($this->isIgnored($problem, $owner));
    }

    public function test_show_and_show_all_remove_only_the_owners_ignores(): void
    {
        $owner = $this->journal->actorCalled('Owner');
        $first = Problem::create($this->observation());
        $second = Problem::create($this->observation(host: '01JHOST0000000000000000002'));
        $other = ActorReference::forUser('01JOTHER000000000000000001');
        $this->change(ProblemItemActionType::Ignore, $first);
        $this->change(ProblemItemActionType::Ignore, $second);
        ProblemIgnore::create($first, $other);

        $this->change(ProblemItemActionType::Show, $first);
        $shownOne = [
            $this->isIgnored($first, $owner),
            $this->isIgnored($second, $owner),
        ];
        $this->journal->asOwner(new ChangeProblemCommand(ProblemBulkAction::ShowAll));

        $this->assertSame([false, true], $shownOne);
        $this->assertFalse($this->isIgnored($second, $owner));
        $this->assertTrue($this->isIgnored($first, $other));
    }

    public function test_a_stale_version_is_refused(): void
    {
        $problem = Problem::create($this->observation());
        $problem->recordObservation($this->observation(release: '6.3.0'));
        $change = new ChangeProblemCommand(new ProblemItemAction(
            ProblemItemActionType::Ignore,
            new ProblemVersion($problem->id, 1),
        ));

        $this->assertThrows(fn () => $this->journal->asOwner($change), ProblemRefused::class);
    }

    private function change(ProblemItemActionType $type, Problem $problem): void
    {
        $shown = new ProblemVersion($problem->id, $problem->version);
        $this->journal->asOwner(new ChangeProblemCommand(new ProblemItemAction($type, $shown)));
    }

    private function recordChange(ProblemItemActionType $type, int $version): ChangeProblemCommand
    {
        $shown = new ProblemVersion($this->active()->id, $version);

        return new ChangeProblemCommand(new ProblemItemAction($type, $shown));
    }

    private function isIgnored(Problem $problem, ActorReference $owner): bool
    {
        return Problem::query()->whereKey($problem->id)->hiddenFrom($owner)->exists();
    }

    private function observation(
        string $host = self::HOST,
        string $since = '2026-11-28 15:00:00',
        string $release = '6.2.0',
    ): ProblemObservation {
        return new ProblemObservation(
            new ProblemSubject(ProblemType::InstallationService, $host),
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
