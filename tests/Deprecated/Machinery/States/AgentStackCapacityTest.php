<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\States;

use App\Deprecated\States\AgentStack;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Exceptions\StackTooDeep;
use App\Deprecated\States\StartPayloads\OutputStart;
use App\Deprecated\States\StartPayloads\StopHoldStart;
use App\Deprecated\States\StateBuilder;
use App\Deprecated\States\StopHoldState;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\StateStack;
use Tests\Deprecated\TestCase;

/**
 * A stack holds at most its depth limit of frames: the push past it is refused, whatever state it pushes.
 */
#[TestsMachinery(AgentStack::class)]
final class AgentStackCapacityTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_push_onto_a_full_stack_is_refused(): void
    {
        $this->journal->owner()->agent('Writer');
        $writer = $this->journal->agentCalled('Writer');
        $target = new StackTarget($writer->id, $this->journal->sessionOf('Writer')->id);
        $states = $this->app->make(StateBuilder::class);
        $stack = new StateStack($this->app, $target)->stack();

        while (count($stack->frames()) < AgentStack::DEPTH_LIMIT) {
            $stack = $stack->withStateOnTop($states->make(new OutputStart(strtolower((string) Str::ulid()), $writer->id, 1)));
        }

        $this->assertThrows(
            fn () => $stack->withStateOnTop($states->makeAs(StopHoldState::class, new StopHoldStart($target, 'hold-1'))),
            StackTooDeep::class,
        );
    }
}
