<?php

declare(strict_types=1);

namespace Tests\Engine\Replay;

use PHPUnit\Framework\Attributes\TestWith;
use Tests\Hooks\Counting\HeldCounts;
use Tests\Hooks\Counting\ReplayVerdict;
use Tests\Hooks\Counting\WorkCounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReplayVerdict::class)]
final class ReplayVerdictTest extends EngineTestCase
{
    use MadeUpPlay;

    public function test_the_same_work_passes_and_names_nothing(): void
    {
        $verdict = $this->verdictOn($this->madeUpPlay());

        $this->assertTrue($verdict->passed());
        $this->assertSame(['', 'PASSED'], $verdict->lines());
    }

    public function test_a_kind_that_asks_a_little_more_is_named_and_passes(): void
    {
        $verdict = $this->verdictOn($this->madeUpPlay(queries: 110, all: 1_010));

        $this->assertTrue($verdict->passed());
        $this->assertSame(
            ['', 'more  in all, queries: 1000 -> 1010', 'more  tool tasks_index, for one: queries 10.0 -> 11.0', 'PASSED'],
            $verdict->lines(),
        );
    }

    #[TestWith([130, 1_000])]
    #[TestWith([100, 1_031])]
    public function test_a_spike_of_a_kind_or_of_the_whole_fails(int $queries, int $all): void
    {
        $this->assertFalse($this->verdictOn($this->madeUpPlay($queries, $all))->passed());
    }

    #[TestWith([20, 22, true])]
    #[TestWith([20, 30, false])]
    #[TestWith([20, 23, false])]
    #[TestWith([0, 20, true])]
    public function test_a_hook_that_starts_more_programs_fails_the_play(int $before, int $now, bool $isPassed): void
    {
        $play = function (int $programs): array {
            $play = $this->madeUpPlay();

            $play['work'][WorkCounts::COSTS]['hook PreToolUse'] = [
                WorkCounts::TIMES => 10,
                HeldCounts::PROGRAMS => $programs,
            ];

            return $play;
        };

        $verdict = new ReplayVerdict($play($now), HeldCounts::of($play($before)));

        $this->assertSame($isPassed, $verdict->passed(), implode("\n", $verdict->lines()));
        $this->assertStringContainsString('hook PreToolUse, for one: programs', implode("\n", $verdict->lines()));
    }

    public function test_a_failed_start_a_missing_hook_and_a_new_error_fail_without_the_reason_of_the_start(): void
    {
        $verdict = $this->verdictOn($this->madeUpPlay(
            refusals: ['start    builder: secret words' => 1, 'hook     Stop: 500' => 1, 'journal  x: kept open' => 3],
            missingHooks: ['PreToolUse, of the agents that were started'],
            toolErrors: ['tool tasks_index' => 2],
        ));
        $text = implode("\n", $verdict->lines());

        $this->assertFalse($verdict->passed());
        $this->assertStringContainsString('start builder', $text);
        $this->assertStringNotContainsString('secret words', $text);
        $this->assertStringContainsString('PreToolUse, of the agents', $text);
        $this->assertStringContainsString('hook Stop: 500: 0 -> 1', $text);
        $this->assertStringContainsString('tool tasks_index: 0 -> 2', $text);
        $this->assertStringNotContainsString('kept open', $text);
        $this->assertSame('FAILED', array_last($verdict->lines()));
    }

    public function test_errors_the_version_before_had_as_well_pass(): void
    {
        $play = $this->madeUpPlay(refusals: ['hook     Stop: 500' => 1], toolErrors: ['tool tasks_index' => 2]);

        $this->assertTrue(new ReplayVerdict($play, HeldCounts::of($play))->passed());
    }

    public function test_a_failure_names_the_line_of_code_that_asks_more(): void
    {
        $earlier = $this->madeUpPlay(code: ['select actors: Hooks.php:4' => 10]);
        $play = $this->madeUpPlay(queries: 130, code: ['select actors: Hooks.php:4' => 40]);

        $verdict = new ReplayVerdict($play, HeldCounts::of($earlier), $earlier);

        $this->assertContains('code  +30 select actors: Hooks.php:4', $verdict->lines());
    }

    public function test_a_play_with_nothing_to_compare_with_or_with_a_failure_around_it_fails(): void
    {
        $this->assertFalse(new ReplayVerdict($this->madeUpPlay(), null)->passed());

        $play = $this->madeUpPlay();

        $this->assertFalse(new ReplayVerdict($play, HeldCounts::of($play), failures: ['out of memory'])->passed());
    }

    /**
     * The verdict on the play, held against a made-up release.
     *
     * @param  array<string, mixed>  $play
     */
    private function verdictOn(array $play): ReplayVerdict
    {
        return new ReplayVerdict($play, HeldCounts::of($this->madeUpPlay()));
    }
}
