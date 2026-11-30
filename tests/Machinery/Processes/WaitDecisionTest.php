<?php

declare(strict_types=1);

namespace Tests\Machinery\Processes;

use App\Access\ShellAdmission;
use App\CommandRules\Enums\WaitPolicy;
use App\Processes\Exceptions\ForegroundSecondsInvalid;
use App\Processes\ForegroundDeadline;
use App\Processes\Values\WaitDecision;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Processes\ClassifiesLines;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * An admitted command may go on past the foreground deadline only when every part is a one-shot check or build and
 * nothing holds it; the first part that is not holds it, whatever the order of the parts.
 */
#[TestsMachinery(ShellAdmission::class)]
final class WaitDecisionTest extends TestCase
{
    use ClassifiesLines;
    use RefreshHookDatabase;

    /**
     * @return iterable<string, array{string, WaitPolicy}>
     */
    public static function lines(): iterable
    {
        yield 'a test run' => ['php artisan test', WaitPolicy::Timed];

        yield 'a static analysis' => ['vendor/bin/phpstan analyse', WaitPolicy::Timed];

        yield 'a one-shot build' => ['vite build', WaitPolicy::Timed];

        yield 'a build that watches' => ['vite build --watch', WaitPolicy::Foreground];

        yield 'a formatter that fixes' => ['vendor/bin/pint', WaitPolicy::Foreground];

        yield 'a read' => ['cat README.md', WaitPolicy::Foreground];
    }

    #[DataProvider('lines')]
    public function test_only_a_one_shot_check_or_build_is_timed(string $line, WaitPolicy $policy): void
    {
        $this->assertSame($policy, $this->classify($line)->waitDecision()->policy, $line);
    }

    public function test_the_order_of_a_mixed_line_changes_neither_the_decision_nor_what_holds_it(): void
    {
        $readFirst = $this->classify('cat README.md && php artisan test')->waitDecision();
        $readLast = $this->classify('php artisan test && cat README.md')->waitDecision();

        $this->assertSame(
            [WaitPolicy::Foreground, WaitPolicy::Foreground, 'rule:core.cat@1'],
            [$readFirst->policy, $readLast->policy, $readFirst->vetoReason],
        );
        $this->assertSame($readFirst->vetoReason, $readLast->vetoReason);
    }

    public function test_a_redirect_holds_a_timed_check_in_the_foreground(): void
    {
        $decision = $this->classify('php artisan test > out.txt')->waitDecision();

        $this->assertSame([WaitPolicy::Foreground, false], [$decision->policy, $decision->vetoReason === '']);
    }

    public function test_the_foreground_seconds_outside_one_to_three_hundred_are_refused(): void
    {
        $this->assertSame(10, new ForegroundDeadline(10)->seconds());
        $this->assertThrows(fn () => new ForegroundDeadline(0)->seconds(), ForegroundSecondsInvalid::class);
        $this->assertThrows(fn () => new ForegroundDeadline(301)->seconds(), ForegroundSecondsInvalid::class);
    }

    public function test_a_run_the_journal_starts_itself_stays_in_the_foreground(): void
    {
        $this->assertFalse(WaitDecision::outsideAgentCall()->isTimed());
    }
}
