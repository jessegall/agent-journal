<?php

declare(strict_types=1);

namespace Tests\Machinery\States;

use App\States\AgentStack;
use App\States\Exceptions\StackTooDeep;
use App\States\StartPayloads\OutputStart;
use App\States\StartPayloads\StopHoldStart;
use App\States\StateBuilder;
use App\States\StopHoldState;
use App\Values\StackTarget;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Seeding\StateStack;
use Tests\TestCase;

/**
 * A full stack keeps its top places free: ordinary work stops two short of the limit, and a hold still goes on.
 */
#[TestsMachinery(AgentStack::class)]
final class StackRoomTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_ordinary_work_leaves_the_last_places_free_for_a_hold(): void
    {
        $this->journal->owner()->agent('Writer');
        $writer = $this->journal->agentCalled('Writer');
        $target = new StackTarget($writer->id, $this->journal->sessionOf('Writer')->id);
        $states = $this->app->make(StateBuilder::class);
        $stack = new StateStack($this->app, $target)->stack();

        while (count($stack->frames()) < AgentStack::DEPTH_LIMIT - 2) {
            $stack = $stack->withStateOnTop($states->make(new OutputStart(strtolower((string) Str::ulid()), $writer->id, 1)));
        }

        $this->assertThrows(
            fn () => $stack->withStateOnTop($states->make(new OutputStart(strtolower((string) Str::ulid()), $writer->id, 1))),
            StackTooDeep::class,
        );

        $held = $stack->withStateOnTop($states->makeAs(StopHoldState::class, new StopHoldStart($target, 'hold-1')));

        $this->assertCount(AgentStack::DEPTH_LIMIT - 1, $held->frames());
    }
}
