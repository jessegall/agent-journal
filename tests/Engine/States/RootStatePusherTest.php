<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\States\Listeners\RootStatePusher;
use App\Engine\States\Models\ActorFrame;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\ListenerTest;

#[ListenerTest(RootStatePusher::class)]
final class RootStatePusherTest extends TestDomainTestCase
{
    public function test_a_new_actor_gets_the_root_state_of_its_type_on_its_stack(): void
    {
        $actor = $this->actor();

        $this->assertSame(['boxes.root'], $this->stackTypes($actor->actorId()));
    }

    public function test_the_root_state_is_not_pushed_twice(): void
    {
        $actor = $this->actor();
        $pusher = $this->app->make(RootStatePusher::class);

        $pusher->handle($actor);
        $pusher->handle($actor);

        $this->assertSame(['boxes.root'], $this->stackTypes($actor->actorId()));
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
