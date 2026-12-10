<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Hooks;

use App\Deprecated\Records\Commands\UnlinkRecords\UnlinkRecordsCommand;
use App\Deprecated\Records\Dtos\RecordPair;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Engine\Support\Exceptions\TickCommandLimitExceeded;
use App\Deprecated\States\Engine\Support\Ticks\TickCommandList;
use App\Deprecated\States\Engine\Ticks\ElapsedTime;
use App\Deprecated\States\Engine\Ticks\TickContext;
use App\Deprecated\States\StateCatalog\StateTypeRegistry;
use App\Deprecated\States\StateLoading\RegisteredStateType;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Hooks\Ticks\ScriptedOccurrenceGuard;
use Tests\Fixtures\Hooks\Ticks\ScriptedTickState;
use Tests\Fixtures\Hooks\Ticks\TickState;
use Tests\Fixtures\Hooks\Ticks\UnreadState;
use Tests\Deprecated\Support\TestActorFactory;

/**
 * A state type ticks only when its state class carries the Ticks attribute; a tick answers a few
 * ordered commands at most and is told exactly the time, its delta, its entry time and its stack.
 */
final class TickDeclarationsTest extends TestCase
{
    public function test_only_states_marked_as_ticking_tick(): void
    {
        $registry = new StateTypeRegistry();
        $registry->register(RegisteredStateType::named('test.ticking', TickState::class));
        $registry->register(RegisteredStateType::named('test.scripted', ScriptedTickState::class));
        $registry->register(RegisteredStateType::named('test.plain', UnreadState::class));

        $this->assertSame(['test.ticking', 'test.scripted'], $registry->tickingTypeKeys());
        $this->assertSame(ScriptedOccurrenceGuard::class, $registry->get('test.ticking')->tickGuard());
    }

    public function test_a_tick_replies_at_most_ten_commands_in_order(): void
    {
        $commands = array_map(fn (int $number) => $this->command($number), range(1, 10));

        $this->assertSame($commands, TickCommandList::of(...$commands)->all());
        $this->assertTrue(TickCommandList::none()->isEmpty());
        $this->expectException(TickCommandLimitExceeded::class);
        TickCommandList::of(...[...$commands, $this->command(11)]);
    }

    public function test_the_tick_context_has_exactly_four_public_fields(): void
    {
        $context = new TickContext(
            CarbonImmutable::now(),
            ElapsedTime::zero(true),
            CarbonImmutable::now(),
            new StackTarget('a', 's'),
        );
        $fields = array_values(array_map(
            fn (ReflectedProperty $property) => $property->name(),
            array_filter(
                Reflector::of($context)->properties(),
                fn (ReflectedProperty $property) => $property->isPublic(),
            ),
        ));

        $this->assertSame(['now', 'delta', 'enteredAt', 'target'], $fields);
    }

    private function command(int $number): UnlinkRecordsCommand
    {
        $source = TestActorFactory::record('tasks.task', $number);
        $target = TestActorFactory::record('tasks.task', $number + 100);

        return new UnlinkRecordsCommand(new RecordPair(
            $source,
            $target,
        ));
    }
}
