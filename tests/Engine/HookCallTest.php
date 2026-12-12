<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use PhpOption\None;

#[EngineTest(HookCall::class)]
final class HookCallTest extends EngineTestCase
{
    public function test_the_context_percent_is_the_tokens_in_use_of_the_window(): void
    {
        $call = $this->callWith(['journal_context_tokens' => 160_000, 'journal_context_window' => 200_000]);

        $this->assertSame(80, $call->contextPercent()->get());
    }

    public function test_a_percent_the_program_reported_comes_before_one_worked_out(): void
    {
        $call = $this->callWith([
            'journal_context_percent' => 42.5,
            'journal_context_tokens' => 160_000,
            'journal_context_window' => 200_000,
        ]);

        $this->assertSame(42, $call->contextPercent()->get());
    }

    public function test_a_call_without_a_window_has_no_context_percent(): void
    {
        $call = $this->callWith(['journal_context_tokens' => 160_000]);

        $this->assertTrue($call->contextPercent()->isEmpty());
    }

    public function test_a_session_start_after_a_compaction_says_so(): void
    {
        $this->assertTrue($this->callWith(['source' => 'compact'])->isAfterCompaction());
        $this->assertFalse($this->callWith(['source' => 'startup'])->isAfterCompaction());
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return HookCall
     */
    private function callWith(array $payload): HookCall
    {
        return new HookCall(
            'SessionStart',
            '',
            None::create(),
            $payload,
            ToolType::Other,
            None::create(),
        );
    }
}
