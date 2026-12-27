<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Sessions\Commands\LoseAgentSession\LoseAgentSessionCommand;
use Domain\Chat\Listeners\ShowLostSession;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ShowLostSession::class)]
final class ShowLostSessionTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_the_chat_says_that_the_agent_begins_a_new_session(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Agents'));
        $chatId = $this->openInbox('Bike shop', [$user, $agent])->id;
        $session = $this->recordSession($agent, AppServerDriver::class, 'codex-1');

        $this->dispatch(new LoseAgentSessionCommand($session->id));

        $mark = ChatMark::query()->where('inbox_id', $chatId)->sole();

        $this->assertSame($agent->actorId(), $mark->actor_id);
        $this->assertSame(__('chat.agent_change.new_session'), $mark->agent_change->get()->text);
    }
}
