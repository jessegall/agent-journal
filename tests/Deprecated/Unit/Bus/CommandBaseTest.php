<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Bus;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Command;
use App\Deprecated\Bus\CommandGrammar;
use App\Deprecated\Bus\Exceptions\CommandDispatcherMissing;
use App\Deprecated\Support\PlainValue;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Bus\Proof\BoundItem;

/**
 * The base command binds its dispatcher by clone-with on PHP 8.5: a bound copy keeps the exact actor, the original
 * stays unbound, and the private slot never shows in reflection, public fields or fingerprints.
 */
final class CommandBaseTest extends TestCase
{
    public function test_first_binding_keeps_the_exact_actor_and_leaves_the_original_unbound(): void
    {
        $item = new BoundItem('Seeds', 3);
        $agent = ActorReference::forAgent('agent-1');

        $bound = $item->withDispatcher($agent);

        $this->assertInstanceOf(BoundItem::class, $bound);
        $this->assertNotSame($item, $bound);
        $this->assertSame($agent, $bound->actor());
        $this->expectException(CommandDispatcherMissing::class);
        $item->actor();
    }

    public function test_rebinding_a_bound_copy_keeps_the_first_copy_and_every_business_value(): void
    {
        $item = new BoundItem('Seeds', 3);
        $agent = ActorReference::forAgent('agent-1');
        $user = ActorReference::forUser('user-1');

        $bound = $item->withDispatcher($agent);
        $rebound = $bound->withDispatcher($user);

        $this->assertSame($user, $rebound->actor());
        $this->assertSame($agent, $bound->actor());

        foreach ([$bound, $rebound] as $copy) {
            $this->assertSame('Seeds', $copy->title);
            $this->assertSame(3, $copy->quantity);
        }
    }

    public function test_the_private_slot_is_absent_from_grammar_reflection_public_fields_and_fingerprints(): void
    {
        $item = new BoundItem('Seeds', 3);
        $bound = $item->withDispatcher(ActorReference::forAgent('agent-1'));
        $properties = array_map(
            fn (ReflectedProperty $property) => $property->name(),
            Reflector::of(BoundItem::class)->properties(),
        );
        $grammar = new CommandGrammar(fn (string $class) => true);

        $this->assertSame(['title', 'quantity'], $properties);
        $this->assertNull($grammar->problemWithProperties(BoundItem::class));
        $this->assertSame(['title' => 'Seeds', 'quantity' => 3], get_object_vars($bound));
        $this->assertSame(PlainValue::of($item), PlainValue::of($bound));
        $this->assertSame(PlainValue::digestOf($item), PlainValue::digestOf($bound));
    }

    public function test_the_lifecycle_methods_are_final_and_an_unbound_read_names_the_command(): void
    {
        $command = Reflector::of(Command::class);

        $this->assertTrue($command->method('actor')->isFinal());
        $this->assertTrue($command->method('withDispatcher')->isFinal());
        $this->assertTrue($command->property('dispatchingActor')->isPrivate());

        $this->expectException(CommandDispatcherMissing::class);
        $this->expectExceptionMessage(BoundItem::class);
        new BoundItem('Seeds', 3)->actor();
    }
}
