<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use Domain\Chat\Support\ChatBelongings;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatBelongings::class)]
final class ChatBelongingsTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    public function test_each_actor_has_the_chats_it_owns_and_one_without_any_is_left_out(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        [$owner, $member, $idle] = [$this->newActor(), $this->newActor(), $this->newActor()];
        $inboxes->createFor($owner, 'One', [$owner, $member]);
        $inboxes->createFor($owner, 'Two', [$owner]);

        $actorIds = [$owner->actorId(), $member->actorId(), $idle->actorId()];
        $reader = $this->app->make(ChatBelongings::class);

        $show = function () use ($reader, $actorIds, $owner): void {
            $this->assertSame([$owner->actorId() => trans_choice('chat.belongings', 2)], $reader->belongingsOf($actorIds));
        };
        $queries = $this->queriesOn('inboxes', $show);

        $this->assertCount(1, $queries);
        $this->assertStringContainsString('count(*) as total', $queries[0]);
        $this->assertStringContainsString('group by "owner_actor_id"', $queries[0]);
    }
}
