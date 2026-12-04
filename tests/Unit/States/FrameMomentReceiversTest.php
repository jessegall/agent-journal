<?php

declare(strict_types=1);

namespace Tests\Unit\States;

use App\Agents\States\EventDelivery\StateEventResult;
use App\Bus\Exceptions\HandlerResultRefused;
use App\Bus\Results\ChildCommands;
use App\Inboxes\Events\InboxOpened;
use App\States\AgentState;
use App\States\Behaviors\Behavior;
use App\States\Data\StackTarget;
use App\States\Engine\Enums\StackMoment;
use App\States\FrameMoment;
use App\States\Frames\Frame;
use App\States\MomentReplyOrigin;
use App\States\StateLoading\RegisteredStateType;
use App\States\Support\StateLoading\StateBuilder;
use Carbon\CarbonImmutable;
use Generator;
use Tests\TestCase;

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

            public function behaviors(): array
            {
                return [new class($this) extends Behavior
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
        [$owner, $behavior] = $enter->selections();
        $ownerResult = StateEventResult::fromMoment($owner);
        $behaviorResult = StateEventResult::fromMoment($behavior);
        $type = RegisteredStateType::named('test.frame', $state::class);
        $builder = $this->app->make(StateBuilder::class);
        $restored = $builder->restore($type, $behaviorResult->frame->values);

        self::assertSame([0, 1], [$ownerResult->slot, $behaviorResult->slot]);
        self::assertEquals([new InboxOpened('1')], $behaviorResult->effects);
        self::assertSame(2, $restored->enters);

        $resume = new FrameMoment($frame, StackMoment::Resume);
        $exit = new FrameMoment($frame, StackMoment::Exit);
        self::assertEquals([new InboxOpened('resumed')], $resume->effects());
        self::assertEquals([new InboxOpened('exited')], $exit->effects());
    }

    public function test_a_behavior_cannot_push_a_state_through_a_live_lifecycle_origin(): void
    {
        $behavior = new class extends Behavior {};
        $state = new class extends AgentState {};
        $target = new StackTarget('agent', 'session');
        $children = $this->app->make(ChildCommands::class);
        $origin = new MomentReplyOrigin($behavior, 'onEnter', $target, $children);

        $this->expectException(HandlerResultRefused::class);

        $origin->assertEffectAllowed($state);
    }

    public function test_a_behavior_cannot_push_a_state_through_collected_lifecycle_results(): void
    {
        $state = new class extends AgentState
        {
            public function behaviors(): array
            {
                return [new class($this) extends Behavior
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
