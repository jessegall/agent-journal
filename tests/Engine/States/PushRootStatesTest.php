<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use App\Engine\States\Models\ActorFrame;
use App\Engine\Testing\Attributes\CommandTest;
use Tests\Engine\TestDomainTestCase;

#[CommandTest(PushRootStatesCommand::class)]
final class PushRootStatesTest extends TestDomainTestCase
{
    public function test_the_root_of_the_actors_type_goes_to_the_bottom_of_its_stack(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new PushRootStatesCommand($actorId));

        $this->assertSame(['boxes.root'], $this->stackTypesOf($actorId));
    }

    public function test_a_root_that_is_already_there_is_not_pushed_again(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new PushRootStatesCommand($actorId));
        $this->dispatch(new PushRootStatesCommand($actorId));

        $this->assertSame(['boxes.root'], $this->stackTypesOf($actorId));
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
