<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\Settings;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\States\MemoryMarksState;
use Domain\Memory\States\MemoryRootState;
use Domain\Memory\Tests\Support\SeedsMemories;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MemoryMarksState::class)]
final class MemoryMarksStateTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsMemories;

    private const string HALF_FULL_LINE = '55% full';

    public function test_a_context_mark_requests_once_to_weigh_and_holds_the_stop_until_every_memory_is_weighed(): void
    {
        $agent = $this->agent();
        $memory = $this->remember($agent, 'Keep the diff small.', 5);

        $requested = $this->hook($agent, 'UserPromptSubmit', ['journal_context_percent' => 55])->context->getOrElse('');

        $requestedAgain = $this->hook(
            $agent,
            'UserPromptSubmit',
            ['journal_context_percent' => 56],
        )->context->getOrElse('');

        $held = $this->hook($agent, 'Stop')->decision;
        $passedOnce = $this->hook($agent, 'Stop', ['stop_hook_active' => true])->decision;

        $this->asActor(
            $agent,
            fn () => $this->dispatch(
                new WeighMemoriesCommand([$memory->id], WeighMemoriesData::new([$memory->id => 4])),
            ),
        );

        $afterWeighing = $this->hook($agent, 'Stop')->decision;

        $this->assertStringContainsString(self::HALF_FULL_LINE, $requested);
        $this->assertSame('', $requestedAgain);
        $this->assertSame(HookDecision::Deny, $held);
        $this->assertNotSame(HookDecision::Deny, $passedOnce);
        $this->assertNotSame(HookDecision::Deny, $afterWeighing);
    }

    public function test_a_context_whose_window_is_not_reported_asks_nothing_and_holds_no_stop(): void
    {
        $agent = $this->agent();

        $this->remember($agent, 'Keep the diff small.', 5);

        $response = $this->hook($agent, 'UserPromptSubmit', ['journal_context_tokens' => 190_000]);

        $this->assertTrue($response->context->isEmpty());
        $this->assertNotSame(HookDecision::Deny, $this->hook($agent, 'Stop')->decision);
    }

    public function test_an_agent_without_a_memory_is_told_to_write_down_what_it_must_still_know(): void
    {
        $agent = $this->agent();

        $told = $this->hook($agent, 'PostToolUse', ['journal_context_percent' => 80])->context->getOrElse('');

        $this->assertStringContainsString(__('memory.prompts.write_at_mark', ['percent' => 80]), $told);
        $this->assertStringNotContainsString(__('memory.prompts.weigh_at_mark'), $told);
        $this->assertNotSame(HookDecision::Deny, $this->hook($agent, 'Stop')->decision);
    }

    #[TestWith([400_000, ['50', '80']])]
    #[TestWith([500_000, ['50', '80']])]
    #[TestWith([600_000, ['50', '80', '90']])]
    #[TestWith([1_000_000, ['50', '80', '90']])]
    public function test_a_small_context_has_no_mark_so_late_that_nothing_can_be_written_any_more(int $window, array $marks): void
    {
        $agent = $this->agent();
        $told = [];

        foreach (['50', '80', '90'] as $percent) {
            $payload = [
                'journal_context_tokens' => intdiv($window * (int) $percent, 100),
                'journal_context_window' => $window,
            ];

            if ($this->hook($agent, 'PostToolUse', $payload)->context->isDefined()) {
                $told[] = $percent;
            }
        }

        $this->assertSame($marks, $told);
    }

    /**
     * A driver that gives no size of its context gives a rounded percent, so the size worked out from it differs a little
     * at every call.
     *
     * @param  array<int, int>  $tokensAt  the tokens in use, by the percent the driver gives
     * @param  list<int>  $marks
     */
    #[TestWith([
        [
            50 => 100_000,
            80 => 160_180,
            90 => 179_880,
        ],
        [50, 80],
    ])]
    #[TestWith([
        [
            50 => 100_000,
            80 => 159_900,
            90 => 180_200,
        ],
        [50, 90],
    ])]
    #[TestWith([
        [
            50 => 300_000,
            80 => 480_000,
            90 => 540_000,
        ],
        [50, 80, 90],
    ])]
    public function test_a_mark_is_judged_once_from_the_last_reminder_however_the_size_is_rounded(
        array $tokensAt,
        array $marks,
    ): void {
        $agent = $this->agent();
        $told = [];

        foreach ($tokensAt as $percent => $tokens) {
            $payload = [
                'journal_context_percent' => $percent,
                'journal_context_tokens' => $tokens,
            ];

            foreach ([1, 2] as $call) {
                if ($this->hook($agent, 'PostToolUse', $payload)->context->isDefined()) {
                    $told[] = $percent;
                }
            }
        }

        $this->assertSame($marks, $told);
    }

    #[TestWith(['SessionStart', ['source' => 'clear'], true])]
    #[TestWith(['SessionStart', ['source' => 'compact'], true])]
    #[TestWith(['SessionStart', ['source' => 'startup'], true])]
    #[TestWith(['SessionResume', ['source' => 'resume'], false])]
    public function test_a_mark_asks_again_in_a_context_that_starts_over(
        string $event,
        array $payload,
        bool $asksAgain,
    ): void {
        $agent = $this->agent();

        $this->remember($agent, 'Keep the diff small.', 5);

        $this->hook($agent, 'UserPromptSubmit', ['journal_context_percent' => 55]);
        $this->hook($agent, $event, $payload);

        $secondResponse = $this->hook(
            $agent,
            'UserPromptSubmit',
            ['journal_context_percent' => 55],
        )->context->getOrElse('');

        $this->assertSame($asksAgain, str_contains($secondResponse, self::HALF_FULL_LINE));
    }

    public function test_a_due_weighing_holds_the_stop_before_the_work_count_does(): void
    {
        $agent = $this->agent();

        $this->remember($agent, 'Keep the diff small.', 5);

        $required = $this->app->make(Settings::class)->numberOf(MemoryRootState::TOOL_USES_BEFORE_MEMORY_REQUIRED);

        $this->useTools($agent, $required);

        $this->hook($agent, 'UserPromptSubmit', ['journal_context_percent' => 55]);

        $held = $this->hook($agent, 'Stop');

        $this->assertSame(HookDecision::Deny, $held->decision);
        $this->assertStringStartsWith(__('memory.prompts.weigh_before_stop'), $held->reason->get());
    }

    #[TestWith([9, false])]
    #[TestWith([10, true])]
    #[TestWith([12, true])]
    public function test_the_first_mark_asks_to_go_through_the_permanent_memories_from_ten_on(
        int $permanent,
        bool $asksToGoThrough,
    ): void {
        $agent = $this->agent();

        $this->remember($agent, 'Keep the diff small.', 5);
        $this->rememberPermanentMemories($agent, $permanent);

        $told = $this->hook($agent, 'UserPromptSubmit', ['journal_context_percent' => 55])->context->getOrElse('');

        $this->assertSame(
            $asksToGoThrough,
            str_contains($told, __('memory.prompts.go_through_permanent', ['count' => $permanent])),
        );
    }

    public function test_another_number_in_the_settings_moves_the_request_after_a_compaction(): void
    {
        $agent = $this->agent();

        $this->dispatch(new UpdateSettingCommand(MemoryRootState::PERMANENT_REVIEW_FROM, 3));

        $this->remember($agent, 'Keep the diff small.', 5);
        $this->rememberPermanentMemories($agent, 2);

        $beforeTheNumber = $this->hook($agent, 'UserPromptSubmit', ['journal_context_percent' => 55]);

        $this->assertStringNotContainsString(
            __('memory.prompts.go_through_permanent', ['count' => 2]),
            $beforeTheNumber->context->getOrElse(''),
        );

        $this->rememberPermanently($agent, 'Permanent memory 3.');

        $this->hook($agent, 'SessionStart', ['source' => 'compact']);

        $fromTheNumber = $this->hook($agent, 'UserPromptSubmit', ['journal_context_percent' => 55]);

        $this->assertStringContainsString(
            __('memory.prompts.go_through_permanent', ['count' => 3]),
            $fromTheNumber->context->getOrElse(''),
        );
    }

    public function test_the_permanent_memories_are_gone_through_once_after_each_compaction_at_its_first_mark(): void
    {
        $agent = $this->agent();

        $this->remember($agent, 'Keep the diff small.', 5);
        $this->rememberPermanentMemories($agent, 10);

        $line = __('memory.prompts.go_through_permanent', ['count' => 10]);

        $firstMark = $this->hook($agent, 'UserPromptSubmit', ['journal_context_percent' => 55])->context->getOrElse('');
        $secondMark = $this->hook($agent, 'PostToolUse', ['journal_context_percent' => 80])->context->getOrElse('');

        $this->hook($agent, 'SessionStart', ['source' => 'compact']);

        $firstAfterCompaction = $this->hook(
            $agent,
            'UserPromptSubmit',
            ['journal_context_percent' => 55],
        )->context->getOrElse('');

        $secondAfterCompaction = $this->hook(
            $agent,
            'PostToolUse',
            ['journal_context_percent' => 80],
        )->context->getOrElse('');

        $this->assertStringContainsString($line, $firstMark);
        $this->assertStringNotContainsString($line, $secondMark);
        $this->assertStringContainsString($line, $firstAfterCompaction);
        $this->assertStringNotContainsString($line, $secondAfterCompaction);
    }

    /**
     * @param  Actor  $agent
     * @param  int  $count
     * @return void
     */
    private function rememberPermanentMemories(Actor $agent, int $count): void
    {
        for ($number = 1; $number <= $count; $number++) {
            $this->rememberPermanently($agent, "Permanent memory {$number}.");
        }
    }

    /**
     * @param  Actor  $agent
     * @param  int  $count
     * @return void
     */
    private function useTools(Actor $agent, int $count): void
    {
        for ($use = 0; $use < $count; $use++) {
            $this->hook($agent, 'PostToolUse');
        }
    }
}
