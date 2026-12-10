<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\States;

use App\Agents\States\EventDelivery\StateEventResult;
use App\Deprecated\Bus\Exceptions\HandlerResultRefused;
use App\Deprecated\Bus\Results\ChildCommandDeclaration;
use App\Inboxes\Events\InboxOpened;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Behaviors\Behaviour;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Engine\Enums\StackMoment;
use App\Deprecated\States\FrameMoment;
use App\Deprecated\States\Frames\Frame;
use App\Deprecated\States\MomentReplyOrigin;
use App\Deprecated\States\StateLoading\RegisteredStateType;
use App\Deprecated\States\Support\StateLoading\StateBuilder;
use Carbon\CarbonImmutable;
use Generator;
use Tests\Deprecated\TestCase;

final class FrameMomentReceiversTest extends TestCase
{
    public function test_lifecycle_replies_keep_the_receiver_slots_and_the_owner_restores_its_progress(): void
    {
        $state = new class extends AgentState
        {
            public int $enters = 0;
            public function onEnter(): void
            {
                $this->enters++;
            }
            public function behaviours(): array
            {
                return [new class($this) extends Behaviour
                {
                    public function __construct(private readonly AgentState $owner) {}
                    /** @return Generator<int, InboxOpened> */
                    public function onEnter(): Generator
                    {
                        yield new InboxOpened((string) $this->owner->enters);
                        $this->owner->enters++;
                    }
                    public function onResume(): InboxOpened
                    {
                        return new InboxOpened('resumed');
                    }
                    public function onExit(): InboxOpened
                    {
                        return new InboxOpened('exited');
                    }
                }];
            }
        };

        $frame = new Frame('frame', 'test.frame', $state, CarbonImmutable::now());
        $enter = new FrameMoment($frame, StackMoment::Enter);
        [$owner, $behaviour] = $enter->selections();
        $ownerResult = StateEventResult::fromMoment($owner);
        $behaviourResult = StateEventResult::fromMoment($behaviour);
        $type = RegisteredStateType::named('test.frame', $state::class);
        $builder = $this->app->make(StateBuilder::class);
        $restored = $builder->restore($type, $behaviourResult->frame->values);

        self::assertSame([0, 1], [$ownerResult->slot, $behaviourResult->slot]);
        self::assertEquals([new InboxOpened('1')], $behaviourResult->effects);
        self::assertSame(2, $restored->enters);

        $resume = new FrameMoment($frame, StackMoment::Resume);
        $exit = new FrameMoment($frame, StackMoment::Exit);
        self::assertEquals([new InboxOpened('resumed')], $resume->effects());
        self::assertEquals([new InboxOpened('exited')], $exit->effects());
    }

    public function test_a_behaviour_cannot_push_a_state_through_a_live_lifecycle_origin(): void
    {
        $behaviour = new class extends Behaviour {};
        $state = new class extends AgentState {};
        $target = new StackTarget('agent', 'session');
        $children = $this->app->make(ChildCommandDeclaration::class);
        $origin = new MomentReplyOrigin($behaviour, 'onEnter', $target, $children);

        $this->expectException(HandlerResultRefused::class);

        $origin->assertEffectAllowed($state);
    }

    public function test_a_behaviour_cannot_push_a_state_through_collected_lifecycle_results(): void
    {
        $state = new class extends AgentState
        {
            public function behaviours(): array
            {
                return [new class($this) extends Behaviour
                {
                    public function __construct(private readonly AgentState $owner) {}

                    public function onEnter(): AgentState
                    {
                        return $this->owner;
                    }
                }];
            }
        };
        $frame = new Frame('frame', 'test.frame', $state, CarbonImmutable::now());
        $moment = new FrameMoment($frame, StackMoment::Enter);

        $this->expectException(HandlerResultRefused::class);

        $moment->effects();
    }
}
