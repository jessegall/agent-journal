<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use Domain\Terminals\Http\Controllers\TakeWaitingAgentsController;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TakeWaitingAgentsController::class)]
final class TakeWaitingAgentsControllerTest extends EngineTestCase
{
    use DispatchesLocalAgents;

    public function test_a_terminal_gets_the_agents_that_wait_for_it_and_a_stranger_gets_nothing(): void
    {
        $parent = $this->startedParent();

        $this->dispatchedBy($parent);
        $this->withExceptionHandling();

        $this->withToken('no-such-run')->post(route('terminals.subagents'))->assertUnauthorized();

        $this->withToken('a-terminal-token')
            ->post(route('terminals.subagents'), ['logins' => true])
            ->assertOk()
            ->assertJsonCount(1, 'subagents')
            ->assertJsonPath('subagents.0.driver', 'codex');

        $this->post(route('terminals.subagents'), ['logins' => true])->assertJsonCount(0, 'subagents');
    }
}
