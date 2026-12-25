<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Listeners\AddReadChatToRun;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(AddReadChatToRun::class)]
final class AddReadChatToRunTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_turn_counts_for_each_chat_the_agent_read_a_message_of(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);

        $began = $this->openInbox('Work', [$user, $agent]);
        $other = $this->openInbox('Garden', [$user, $agent]);

        $run = $this->workInRun($agent, $began->id);
        $messageId = $this->asActor($user, static fn (): string => $inboxes->send($other->id, 'Close them all.')->id);

        $this->asActor($agent, static fn () => $inboxes->read($other->id, [$messageId => 1]));

        $this->assertSame(
            [InboxSubject::of($began->id), InboxSubject::of($other->id)],
            $run->refresh()->subjects(),
        );
    }
}
