<?php

declare(strict_types=1);

namespace Tests\Unit\Hooks;

use App\Engine\Enums\NoSubject;
use App\Sessions\States\ReadyState;
use App\States\Exceptions\StartPayloadRefused;
use App\States\ReadMessageState;
use App\States\References\SubjectReference;
use App\States\StartPayloads\InboxReading;
use App\States\StartPayloads\SessionStart;
use App\States\States;
use App\Values\StackTarget;
use Tests\TestCase;

/**
 * A new state starts from the payload it declares: the one state that takes a payload is made from it, a payload a
 * state does not take is refused where it is made, and a payload several states share needs the class named.
 */
final class StatesTest extends TestCase
{
    public function test_the_one_state_that_takes_a_payload_is_made_from_it(): void
    {
        $state = $this->app->make(States::class)->make(new InboxReading('inbox-1', 'agent-1'));

        $this->assertInstanceOf(ReadMessageState::class, $state);
        $this->assertEquals(new SubjectReference('inbox-1', 0), $state->subject());
    }

    public function test_a_payload_the_state_does_not_take_is_refused(): void
    {
        $this->expectException(StartPayloadRefused::class);

        $this->app->make(States::class)->makeAs(ReadyState::class, new InboxReading('inbox-1', 'agent-1'));
    }

    public function test_a_payload_several_states_share_is_refused_without_the_class_and_made_with_it(): void
    {
        $start = new SessionStart(new StackTarget('agent-1', 'session-1'));
        $states = $this->app->make(States::class);

        $this->assertThrows(fn () => $states->make($start), StartPayloadRefused::class);

        $ready = $states->makeAs(ReadyState::class, $start);
        $this->assertSame(NoSubject::None, $ready->subject());
    }
}
