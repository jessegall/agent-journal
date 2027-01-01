<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Listeners;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Listeners\ForgetChatMembers;
use Domain\Integrations\Support\ChatMemberMemory;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ForgetChatMembers::class)]
final class ForgetChatMembersTest extends EngineTestCase
{
    public function test_the_members_kept_for_a_chat_are_read_again_once_one_joins_or_leaves(): void
    {
        $owner = $this->actor();
        $joiner = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chatId = $inboxes->createFor($owner, 'Garden', [$owner])->id;
        $members = $this->app->make(ChatMemberMemory::class);

        $this->assertSame([$owner->actorId()], $members->idsOf($chatId));

        $inboxes->addMember($chatId, $joiner->actorId());

        $this->assertSame([$owner->actorId(), $joiner->actorId()], $members->idsOf($chatId));

        $inboxes->removeMember($chatId, $joiner->actorId());

        $this->assertSame([$owner->actorId()], $members->idsOf($chatId));
    }
}
