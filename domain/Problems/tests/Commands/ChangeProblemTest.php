<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Commands;

use App\Installation\Dtos\InstallationProblemSnapshot;
use Carbon\CarbonImmutable;
use Domain\Problems\Commands\ChangeProblem\ChangeProblemCommand;
use Domain\Problems\Commands\ReconcileProblem\ReconcileProblemCommand;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Dtos\ProblemItemAction;
use Domain\Problems\Dtos\ProblemVersion;
use Domain\Problems\Enums\ProblemBulkAction;
use Domain\Problems\Enums\ProblemItemActionType;
use Domain\Problems\Enums\ProblemType;
use Domain\Problems\Exceptions\ProblemRefused;
use Domain\Problems\Models\Problem;
use Domain\Problems\Support\ProblemPreferenceSet;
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

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        $this->reconcile($this->snapshot($this->failing(exitStatus: 1)));
    }

    public function test_a_problem_is_hidden_and_shown_again(): void
    {
        $this->journal->asOwner($this->recordChange(ProblemItemActionType::Ignore, $this->active()->version));
        $isHidden = $this->isIgnored();

        $this->journal->asOwner($this->recordChange(ProblemItemActionType::Show, $this->active()->version));

        $this->assertTrue($isHidden);
        $this->assertFalse($this->isIgnored());
    }

    public function test_showing_all_shows_every_hidden_problem(): void
    {
        $this->journal->asOwner($this->recordChange(ProblemItemActionType::Ignore, $this->active()->version));

        $this->journal->asOwner(new ChangeProblemCommand(ProblemBulkAction::ShowAll));

        $this->assertFalse($this->isIgnored());
    }

    public function test_a_version_the_owner_did_not_see_is_refused(): void
    {
        $stale = $this->active()->version + 1;
        $hideStale = fn () => $this->journal->asOwner($this->recordChange(ProblemItemActionType::Ignore, $stale));

        $this->assertThrows($hideStale, ProblemRefused::class);
        $this->assertFalse($this->isIgnored());
    }

    private function recordChange(ProblemItemActionType $type, int $version): ChangeProblemCommand
    {
        $shown = new ProblemVersion($this->active()->id, $version);

        return new ChangeProblemCommand(new ProblemItemAction($type, $shown));
    }

    private function isIgnored(): bool
    {
        $owner = $this->journal->actorCalled('Owner');

        return $this->app->make(ProblemPreferenceSet::class)->isIgnored($this->active(), $owner);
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
