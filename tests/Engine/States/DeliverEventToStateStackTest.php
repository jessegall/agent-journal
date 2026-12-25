<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\States\Commands\ClearStates\ClearStatesCommand;
use App\Engine\States\Listeners\DeliverEventToStateStack;
use App\Engine\States\Listeners\RootStatePusher;
use App\Engine\States\Models\ActorFrame;
use Tests\Engine\Fixtures\BoxPackingState;
use Tests\Engine\Fixtures\BoxShared;
use Tests\Engine\Fixtures\BoxSigned;
use Tests\Engine\Fixtures\BoxStocked;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\ListenerTest;

#[ListenerTest(DeliverEventToStateStack::class)]
final class DeliverEventToStateStackTest extends TestDomainTestCase
{
    public function test_an_event_reaches_the_stack_of_an_actor_whose_state_listens_for_it(): void
    {
        $actorId = $this->rootedActorId();

        $this->app->make(DeliverEventToStateStack::class)->handle(new BoxStocked('box', BoxPackingState::LABEL));

        $this->assertContains('boxes.packing', $this->stackTypes($actorId));
    }

    public function test_an_event_for_one_actor_reaches_only_that_actors_stack(): void
    {
        $signerId = $this->rootedActorId();
        $otherId = $this->rootedActorId();

        $this->app->make(DeliverEventToStateStack::class)->handle(new BoxSigned($signerId));

        $this->assertContains('boxes.packing', $this->stackTypes($signerId));
        $this->assertSame(['boxes.root'], $this->stackTypes($otherId));
    }

    public function test_an_event_for_several_actors_reaches_only_their_stacks(): void
    {
        $firstId = $this->rootedActorId();
        $secondId = $this->rootedActorId();
        $otherId = $this->rootedActorId();

        $this->app->make(DeliverEventToStateStack::class)->handle(new BoxShared([$firstId, $secondId]));

        $this->assertContains('boxes.packing', $this->stackTypes($firstId));
        $this->assertContains('boxes.packing', $this->stackTypes($secondId));
        $this->assertSame(['boxes.root'], $this->stackTypes($otherId));
    }

    public function test_an_event_for_an_actor_whose_stack_was_cleared_gives_it_its_roots_back_first(): void
    {
        $clearedId = $this->rootedActorId();
        $otherId = $this->rootedActorId();

        $this->travel(61)->minutes();

        foreach ([$clearedId, $otherId] as $actorId) {
            $this->dispatch(new ClearStatesCommand($actorId));
        }

        $this->app->make(DeliverEventToStateStack::class)->handle(new BoxShared([$clearedId]));

        $this->assertContains('boxes.root', $this->stackTypes($clearedId));
        $this->assertContains('boxes.packing', $this->stackTypes($clearedId));
        $this->assertNotContains(ActorFrame::CLEARED, $this->stackTypes($clearedId));
        $this->assertSame([ActorFrame::CLEARED], $this->stackTypes($otherId));
    }

    public function test_an_event_that_names_nobody_reaches_no_stack(): void
    {
        $actorId = $this->rootedActorId();

        $this->app->make(DeliverEventToStateStack::class)->handle(new BoxShared([]));

        $this->assertSame(['boxes.root'], $this->stackTypes($actorId));
    }

    public function test_an_event_stored_before_it_named_its_actors_reaches_every_stack(): void
    {
        $actorId = $this->rootedActorId();
        $stored = sprintf('O:%d:"%s":0:{}', strlen(BoxShared::class), BoxShared::class);

        $this->app->make(DeliverEventToStateStack::class)->handle(unserialize($stored));

        $this->assertContains('boxes.packing', $this->stackTypes($actorId));
    }

    public function test_an_event_any_actor_hears_still_reaches_every_stack(): void
    {
        $firstId = $this->rootedActorId();
        $secondId = $this->rootedActorId();

        $this->app->make(DeliverEventToStateStack::class)->handle(new BoxStocked('box', BoxPackingState::LABEL));

        $this->assertContains('boxes.packing', $this->stackTypes($firstId));
        $this->assertContains('boxes.packing', $this->stackTypes($secondId));
    }

    public function test_an_event_no_state_listens_for_changes_no_stack(): void
    {
        $actorId = $this->rootedActorId();

        $this->app->make(DeliverEventToStateStack::class)->handle(new DriverRunStarted('run', $actorId, 'inbox:chat', DriverRunType::Turn));

        $this->assertSame(['boxes.root'], $this->stackTypes($actorId));
    }

    /**
     * The id of a signed-in actor whose stack holds the root state.
     */
    private function rootedActorId(): string
    {
        $actor = $this->newActor();

        $this->app->make(RootStatePusher::class)->handle($actor);

        return $actor->actorId();
    }

    /**
     * The types of the actor's frames, the top one first.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function stackTypes(string $actorId): array
    {
        return array_map(
            static fn (ActorFrame $frame): string => $frame->type,
            ActorFrame::query()->forActor($actorId)->topFirst()->get()->all(),
        );
    }
}
