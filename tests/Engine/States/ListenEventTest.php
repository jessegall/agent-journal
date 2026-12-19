<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use App\Engine\States\Models\ActorFrame;
use App\Engine\Testing\Attributes\CommandTest;
use Tests\Engine\Fixtures\BoxStocked;
use Tests\Engine\TestDomainTestCase;

#[CommandTest(ListenEventCommand::class)]
final class ListenEventTest extends TestDomainTestCase
{
    public function test_an_event_reaches_the_states_that_handle_it_and_what_they_yield_is_pushed(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new PushRootStatesCommand($actorId));
        $this->dispatch(new ListenEventCommand($actorId, new BoxStocked('box-1')));

        $this->assertSame(['boxes.root'], $this->stackTypesOf($actorId));

        $this->dispatch(new ListenEventCommand($actorId, new BoxStocked('box-2')));

        $this->assertSame(['boxes.check', 'boxes.root'], $this->stackTypesOf($actorId));
    }

    /**
     * The types of the actor's frames, top first.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function stackTypesOf(string $actorId): array
    {
        return ActorFrame::query()->forActor($actorId)->topFirst()->get()->pluck('type')->all();
    }
}
