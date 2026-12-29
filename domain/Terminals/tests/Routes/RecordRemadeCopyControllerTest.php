<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Claude\ClaudeAccountProvider;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Events\TerminalCopyRemade;
use Domain\Terminals\Http\Controllers\RecordRemadeCopyController;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordRemadeCopyController::class)]
final class RecordRemadeCopyControllerTest extends EngineTestCase
{
    use DispatchesLocalAgents;
    use SeedsAccounts;

    public function test_a_copy_made_anew_is_counted_on_the_chat_of_the_run(): void
    {
        $parent = $this->startedParent();
        $receipt = $this->dispatchedBy($parent, ['read', 'write'], new ClaudeAccountProvider(), 'haiku');
        $actorId = Agent::query()->findOrFail($receipt->agentId)->actor_id;
        $token = $this->startsOf($parent)[0]->token;
        $first = TerminalChat::query()->forAgent($actorId)->sole()->copyId();

        $this->recordEvents();

        $this->withToken($token)->post(route('terminals.copy'))->assertNoContent();

        $chat = TerminalChat::query()->forAgent($actorId)->sole();

        $this->assertSame(1, $chat->copies_remade);
        $this->assertNotSame($first, $chat->copyId());
        $this->assertRaised(TerminalCopyRemade::class);
    }
}
