<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\States\Listeners\DeliverEventToStateStack;
use App\Engine\States\Listeners\RootStatePusher;
use App\Engine\States\Models\ActorFrame;
use App\Engine\Testing\Attributes\ListenerTest;
use PhpOption\None;
use Tests\Engine\Fixtures\BoxPackingState;
use Tests\Engine\Fixtures\BoxStocked;
use Tests\Engine\TestDomainTestCase;

#[ListenerTest(DeliverEventToStateStack::class)]
final class DeliverEventToStateStackTest extends TestDomainTestCase
{
    public function test_an_event_reaches_the_stack_of_an_actor_whose_state_listens_for_it(): void
    {
        $actorId = $this->rootedActorId();

        $this->app->make(DeliverEventToStateStack::class)->handle(new BoxStocked('box', BoxPackingState::LABEL));

        $this->assertContains('boxes.packing', $this->stackTypes($actorId));
    }

    public function test_an_event_no_state_listens_for_changes_no_stack(): void
    {
        $actorId = $this->rootedActorId();

        $this->app->make(DeliverEventToStateStack::class)->handle(new DriverRunStarted('run', $actorId, 'inbox:chat', DriverRunType::Turn, None::create()));

        $this->assertSame(['boxes.root'], $this->stackTypes($actorId));
    }

    /**
     * The id of a signed-in actor whose stack holds the root state.
     */
    private function rootedActorId(): string
    {
        $actor = $this->actor();

        $this->app->make(RootStatePusher::class)->handle($actor);

        return $actor->getKey();
    }

    /**
     * The types of the actor's frames, the top one first.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function stackTypes(string $actorId): array
    {
        return array_map(static fn (ActorFrame $frame): string => $frame->type, ActorFrame::query()->ofActor($actorId)->topFirst()->get()->all());
    }
}
