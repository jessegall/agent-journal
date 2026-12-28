<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\States\Commands\ClearStates\ClearStatesCommand;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use App\Engine\States\Commands\RestoreRootStates\RestoreRootStatesCommand;
use App\Engine\States\Models\ActorFrame;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;

#[TestSubject(RestoreRootStatesCommand::class)]
final class RestoreRootStatesTest extends TestDomainTestCase
{
    use CountsDatabaseQueries;

    public function test_a_cleared_stack_has_the_roots_again_and_no_sign_that_it_was_cleared(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new PushRootStatesCommand($actorId));
        $this->travel(61)->minutes();
        $this->dispatch(new ClearStatesCommand($actorId));
        $this->dispatch(new RestoreRootStatesCommand($actorId));

        $this->assertSame(['boxes.root'], ActorFrame::query()->forActor($actorId)->textsOf('type'));
    }

    public function test_an_actor_that_holds_its_roots_keeps_the_rules_that_were_written(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new PushRootStatesCommand($actorId));

        $reads = $this->queriesOn('tool_cards', fn () => $this->dispatch(new RestoreRootStatesCommand($actorId)));

        $this->assertSame([], $reads);
    }
}
