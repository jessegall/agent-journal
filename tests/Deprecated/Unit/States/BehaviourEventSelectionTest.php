<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\States;

use App\Agents\States\EventDelivery\StateEventResult;
use App\Inboxes\Events\InboxOpened;
use App\Deprecated\States\AgentStack;
use App\Deprecated\States\Contracts\FrameFactory;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Declarations\BehaviourTypeRegistry;
use App\Deprecated\States\Declarations\StateEventDeclaration;
use App\Deprecated\States\Declarations\StateEventRegistry;
use App\Deprecated\States\Declarations\StateMethodRegistry;
use App\Deprecated\States\Frames\Frame;
use App\Deprecated\States\StateMethodSelector;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Engine\Reflection\Reflector;
use Carbon\CarbonImmutable;
use Tests\Fixtures\StateBehaviours\InboxBehaviour;
use Tests\Fixtures\StateBehaviours\InheritedInboxBehaviourState;
use Tests\Deprecated\TestCase;

final class BehaviourEventSelectionTest extends TestCase
{
    public function test_the_inherited_declaration_indexes_a_behaviour_only_listener_once(): void
    {
        $files = $this->app->make(FileService::class);
        $types = new BehaviourTypeRegistry(Reflector::factory(), $files);
        $state = InheritedInboxBehaviourState::class;
        $event = new InboxOpened('inbox');
        $methods = new StateMethodRegistry();

        self::assertSame([InboxBehaviour::class], $types->of($state));
        self::assertTrue($methods->methodFor($state, $event)->isEmpty());

        $listener = $methods->methodFor(InboxBehaviour::class, $event)->get();
        $declaration = new StateEventDeclaration(InboxOpened::class, $listener, 'Core', 'inbox.fixture');
        $events = new StateEventRegistry([$declaration]);

        self::assertSame(['inbox.fixture'], $events->nativeTypesFor($event));
        self::assertTrue($events->contains($event, 'inbox.fixture', $listener));
        self::assertFalse($events->contains($event, 'other.fixture', $listener));
    }

    public function test_each_present_instance_receives_the_fact_and_keeps_its_slot(): void
    {
        $selector = new StateMethodSelector(new StateMethodRegistry());
        $event = new InboxOpened('inbox');
        self::assertSame([], $selector->forEvent($this->stack(false), $event));

        [$first, $second] = $selector->forEvent($this->stack(true), $event);
        $firstReply = $first->replyEvent($event);
        $secondReply = $second->replyEvent($event);
        $kept = StateEventResult::fromSelection($first, [$firstReply]);

        self::assertEquals(new InboxOpened('first'), $firstReply);
        self::assertEquals(new InboxOpened('second'), $secondReply);
        self::assertSame([1, 2], [$first->slot, $second->slot]);
        self::assertTrue($kept->matches($first));
        self::assertFalse($kept->matches($second));
    }

    private function stack(bool $receivesFacts): AgentStack
    {
        $state = new InheritedInboxBehaviourState($receivesFacts);
        $frame = new Frame('frame', 'inbox.fixture', $state, CarbonImmutable::now(), isBottom: true);
        $target = new StackTarget('agent', 'session');

        return new AgentStack([$frame], $this->createStub(FrameFactory::class), $target);
    }
}
