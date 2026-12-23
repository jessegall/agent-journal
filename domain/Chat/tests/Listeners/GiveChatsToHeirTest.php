<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Events\ActorLeft;
use Domain\Chat\Listeners\GiveChatsToHeir;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(GiveChatsToHeir::class)]
final class GiveChatsToHeirTest extends EngineTestCase
{
    public function test_the_heir_of_an_actor_that_left_becomes_a_member_of_the_chats_it_owned_and_no_other(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        [$leaving, $heir, $other] = [$this->newActor(), $this->newActor(), $this->newActor()];
        $owned = $inboxes->createFor($leaving, 'Owned', [$leaving]);
        $joined = $inboxes->createFor($other, 'Joined', [$other, $leaving]);

        $this->app->make(GiveChatsToHeir::class)->handle(new ActorLeft($leaving->actorId(), $heir->actorId()));

        $filters = InboxFilters::all()->withMembers()->only([$owned->id, $joined->id]);
        $chats = $inboxes->findMany($filters);

        $this->assertContains($heir->actorId(), $chats[$owned->id]->memberActorIds());
        $this->assertNotContains($heir->actorId(), $chats[$joined->id]->memberActorIds());
    }
}
