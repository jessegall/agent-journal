<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Claude\ClaudeAccountProvider;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Http\Controllers\NoteOwnFlagsController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteOwnFlagsController::class)]
final class NoteOwnFlagsControllerTest extends EngineTestCase
{
    use DispatchesLocalAgents;
    use SeedsAccounts;

    public function test_the_chat_of_the_run_keeps_the_report(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent, ['read', 'write'], new ClaudeAccountProvider(), 'haiku');
        $actorId = Agent::query()->findOrFail($receipt->agentId)->actor_id;
        $token = $this->startsOf($parent)[0]->token;

        $this->withToken($token)->post(route('terminals.flags'))->assertNoContent();

        $this->assertTrue(TerminalChat::query()->forAgent($actorId)->sole()->has_own_flags);
    }
}
