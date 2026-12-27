<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use Domain\Chat\Support\ChatBelongings;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatBelongings::class)]
final class ChatBelongingsTest extends EngineTestCase
{
    public function test_each_actor_has_the_chats_it_owns_and_one_without_any_is_left_out(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        [$owner, $member, $idle] = [$this->newActor(), $this->newActor(), $this->newActor()];
        $inboxes->createFor($owner, 'One', [$owner, $member]);
        $inboxes->createFor($owner, 'Two', [$owner]);

        $belongings = $this->app->make(ChatBelongings::class)
            ->belongingsOf([$owner->actorId(), $member->actorId(), $idle->actorId()]);

        $this->assertSame([$owner->actorId() => '2 chats'], $belongings);
    }
}
