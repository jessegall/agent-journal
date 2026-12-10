<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Commands;

use App\Installation\Dtos\InstallationProblemSnapshot;
use Carbon\CarbonImmutable;
use Domain\Problems\Commands\ReconcileProblem\ReconcileProblemCommand;
use Domain\Problems\Commands\RecordBrowserErrors\RecordBrowserErrorsCommand;
use Domain\Problems\Dtos\BrowserError;
use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\Enums\ProblemStatus;
use Domain\Problems\Models\Problem;
use Domain\Problems\Support\ProblemScanContext;
use Domain\Problems\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * Errors from the owner's browser open one problem per message and source, the same error again changes nothing,
 * and the problem scan leaves it open.
 */
#[TestsCommand(RecordBrowserErrorsCommand::class)]
final class RecordBrowserErrorsTest extends TestCase
{
    use RefreshHookDatabase;

    private const string MESSAGE = 'TypeError: x is undefined';

    private const string SOURCE = 'resources/js/app.ts:12';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_an_error_opens_one_problem_and_the_same_error_again_changes_nothing(): void
    {
        $error = new BrowserError(self::MESSAGE, self::SOURCE);

        $this->journal->asOwner(new RecordBrowserErrorsCommand([$error]));
        $opened = $this->activeFor($error);
        $this->journal->asOwner(new RecordBrowserErrorsCommand([$error]));

        $this->assertSame(
            [ProblemSeverity::Error, ProblemStatus::Open, 1, 1],
            [$opened->observation->severity, $opened->status, $this->activeFor($error)->version, $this->activeCount()],
        );
    }

    public function test_one_report_opens_a_problem_for_each_message_and_source(): void
    {
        $this->journal->asOwner(new RecordBrowserErrorsCommand([
            new BrowserError(self::MESSAGE, self::SOURCE),
            new BrowserError('TypeError: y is undefined', self::SOURCE),
            new BrowserError(self::MESSAGE, 'resources/js/app.ts:40'),
        ]));

        $this->assertSame(3, $this->activeCount());
    }

    public function test_the_problem_scan_leaves_a_browser_error_open(): void
    {
        $error = new BrowserError(self::MESSAGE, self::SOURCE);
        $this->journal->asOwner(new RecordBrowserErrorsCommand([$error]));
        $now = CarbonImmutable::parse('2026-12-05T22:00:00Z');
        $scan = ProblemScanContext::at($now, $this->emptySnapshot($now));
        $subject = $this->activeFor($error)->observation->subject;

        $this->journal->asSystem(new ReconcileProblemCommand($subject, $scan));

        $this->assertSame(ProblemStatus::Open, $this->activeFor($error)->status);
    }

    private function activeFor(BrowserError $error): Problem
    {
        $subject = $error->observedAt(CarbonImmutable::now())->subject;

        return Problem::query()->activeFor($subject)->firstOrFail();
    }

    private function activeCount(): int
    {
        return Problem::query()->active()->count();
    }

    private function emptySnapshot(CarbonImmutable $now): InstallationProblemSnapshot
    {
        $bytes = json_encode(['version' => 1, 'observedAt' => $now->toIso8601String(), 'services' => []]);

        return InstallationProblemSnapshot::decode((string) $bytes, $now);
    }
}
