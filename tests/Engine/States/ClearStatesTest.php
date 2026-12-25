<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\States\Commands\ClearStates\ClearStatesCommand;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use App\Engine\States\Models\ActorFrame;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\CommandTest;

#[CommandTest(ClearStatesCommand::class)]
final class ClearStatesTest extends TestDomainTestCase
{
    public function test_a_stack_goes_once_it_did_not_change_for_an_hour(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new PushRootStatesCommand($actorId));
        $this->dispatch(new ClearStatesCommand($actorId));

        $this->assertSame(['boxes.root'], $this->stackTypesOf($actorId));

        $this->travel(61)->minutes();
        $this->dispatch(new ClearStatesCommand($actorId));

        $this->assertSame([ActorFrame::CLEARED], $this->stackTypesOf($actorId));
    }

    /**
     * The types of the actor's frames.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function stackTypesOf(string $actorId): array
    {
        return ActorFrame::query()->forActor($actorId)->textsOf('type');
    }
}
