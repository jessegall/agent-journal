<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Domain\Chat\Commands\BoxMessages\BoxMessagesCommand;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BoxMessagesCommand::class)]
final class BoxMessagesTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_what_agents_write_each_other_stands_in_the_chat_from_that_message_on(): void
    {
        $user = $this->actor();
        [$agent, $other] = [$this->agentActor(), $this->agentActor()];
        $agentsId = $this->openInbox('Between agents', [$agent, $other])->id;
        $inboxes = $this->domain(InboxesApi::class);

        $this->asActor($agent, static fn () => $inboxes->send($agentsId, 'An earlier word.'));

        $first = $this->asActor($agent, static fn () => $inboxes->send($agentsId, 'Look at the socket.'));

        // Opened afterwards, so no message stands in it by itself.
        $chatId = $this->openInbox('Talk', [$user, $agent])->id;

        $this->asActor($agent, fn () => $this->dispatch(new BoxMessagesCommand($chatId, $agentsId, $first->id)));

        $boxes = ChatMark::query()->inInbox($chatId)->where('type', ChatMarkType::AgentMessages);
        $box = $boxes->latest('id')->firstOrFail();

        $this->assertSame($agentsId, $box->boxed_inbox_id->get());
        $this->assertStringContainsString($first->id, $box->boxed_from->get());
        $this->assertSame($agent->actorId(), $box->actor_id);
    }
}
