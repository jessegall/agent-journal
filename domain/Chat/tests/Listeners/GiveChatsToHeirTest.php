<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Events\ActorLeft;
use Domain\Chat\Listeners\GiveChatsToHeir;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GiveChatsToHeir::class)]
final class GiveChatsToHeirTest extends EngineTestCase
{
    public function test_the_heir_of_an_actor_that_left_owns_its_chats_also_one_it_was_in_and_no_other(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        [$leaving, $heir, $other] = [$this->newActor(), $this->newActor(), $this->newActor()];
        $owned = $inboxes->createFor($leaving, 'Owned', [$leaving]);
        $shared = $inboxes->createFor($leaving, 'Shared', [$leaving, $heir]);
        $joined = $inboxes->createFor($other, 'Joined', [$other, $leaving]);

        $this->app->make(GiveChatsToHeir::class)->handle(new ActorLeft($leaving->actorId(), $heir->actorId()));

        $filters = InboxFilters::all()->withMembers()->only([$owned->id, $shared->id, $joined->id]);
        $chats = $inboxes->findMany($filters);

        $this->assertContains($heir->actorId(), $chats[$owned->id]->memberActorIds());
        $this->assertNotContains($heir->actorId(), $chats[$joined->id]->memberActorIds());

        foreach ([$owned, $shared] as $chat) {
            $this->assertTrue($inboxes->exists(InboxFilters::changeableBy($heir)->only($chat->id)));
        }
    }
}
