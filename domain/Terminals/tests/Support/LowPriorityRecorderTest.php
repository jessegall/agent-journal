<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use Domain\Terminals\Enums\WaiterHeader;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\LowPriorityAgents;
use Domain\Terminals\Support\LowPriorityRecorder;
use Domain\Terminals\Tests\Concerns\TakesStarts;
use Illuminate\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LowPriorityRecorder::class)]
final class LowPriorityRecorderTest extends EngineTestCase
{
    use TakesStarts;

    public function test_a_program_at_a_low_priority_ends_once_its_agent_rests(): void
    {
        $chat = $this->chatWithoutTerminal();

        $this->askFor('busy')->assertHeaderMissing(WaiterHeader::Leave->value);
        $this->askFor('rests')->assertHeader(WaiterHeader::Leave->value, 'yes');

        $this->assertSame([$chat->agent_actor_id], $this->app->make(LowPriorityAgents::class)->actorIds());
    }

    public function test_a_program_whose_agent_would_not_start_again_goes_on(): void
    {
        $chat = $this->chatWithoutTerminal();

        $chat->noteOwnFlags();

        $this->askFor('rests')->assertHeaderMissing(WaiterHeader::Leave->value);
    }

    public function test_a_program_that_reports_no_low_priority_goes_on(): void
    {
        $this->chatWithoutTerminal();

        $this->withToken('the-takers-own-token')->post(route('terminals.processes'))
            ->assertHeaderMissing(WaiterHeader::Leave->value);

        $this->assertSame([], $this->app->make(LowPriorityAgents::class)->actorIds());
    }

    /**
     * A chat whose agent goes on without its terminal.
     */
    private function chatWithoutTerminal(): TerminalChat
    {
        [$key, $chat] = $this->waitingChat();
        $path = '/terminal/starts/'.strtolower($chat->id);

        $this->withToken($key)->postJson($path, $this->takingOf($chat), $this->machineHeader())->assertOk();

        return $chat->fresh();
    }

    /**
     * The answer to a waiter that reports this state of its agent.
     */
    private function askFor(string $state): TestResponse
    {
        return $this->withToken('the-takers-own-token')
            ->post(route('terminals.processes'), [], [WaiterHeader::LowPriority->value => $state]);
    }
}
