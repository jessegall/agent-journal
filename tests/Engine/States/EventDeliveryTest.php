<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\States\Commands\ClearStates\ClearStatesCommand;
use App\Engine\States\EventDelivery;
use App\Engine\States\Listeners\RootStatePusher;
use App\Engine\States\Models\ActorFrame;
use Tests\Engine\Fixtures\BoxSigned;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;

#[TestSubject(EventDelivery::class)]
final class EventDeliveryTest extends TestDomainTestCase
{
    #[WritesRecords('an actor of an older version, from before it had a stack')]
    public function test_an_actor_without_root_states_gets_them_and_hears_the_event(): void
    {
        $actor = $this->newActor();

        ActorFrame::query()->forActor($actor->actorId())->delete();

        $this->bringTo($actor);

        $this->assertHeard($actor);
    }

    public function test_an_actor_whose_stack_was_cleared_hears_the_event(): void
    {
        $actor = $this->newActor();

        $this->app->make(RootStatePusher::class)->handle($actor);
        $this->travel(61)->minutes();
        $this->dispatch(new ClearStatesCommand($actor->actorId()));

        $this->bringTo($actor);

        $this->assertHeard($actor);
    }

    private function bringTo(Actor $actor): void
    {
        $this->app->make(EventDelivery::class)->toActor($actor->actorId(), new BoxSigned($actor->actorId()));
    }

    private function assertHeard(Actor $actor): void
    {
        $types = ActorFrame::query()->forActor($actor->actorId())->pluck('type')->all();

        $this->assertContains('boxes.root', $types);
        $this->assertContains('boxes.packing', $types);
        $this->assertNotContains(ActorFrame::CLEARED, $types);
    }
}
