<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Unit\Hooks;

use App\Records\Commands\UnlinkRecords\UnlinkRecordsCommand;
use App\States\AgentState;
use App\States\Contracts\Events\Event;
use App\States\Decisions\StateReplyDecision;
use App\States\Declarations\StateMethodRegistry;
use App\States\Exceptions\InvalidStateClass;
use App\States\Exceptions\InvalidStateMethod;
use Domain\Tasks\Events\TaskStarted;
use Domain\Tasks\TasksDomain;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use stdClass;
use Tests\Fixtures\Hooks\HookInputCatalogue;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\TestCase;

final class StateMethodsTest extends TestCase
{
    /**
     * The domains this test uses beside core.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    public function test_loader_metadata_requires_a_concrete_state_class(): void
    {
        $this->expectException(InvalidStateClass::class);

        new StateMethodRegistry()->forState(stdClass::class);
    }

    #[DataProvider('invalidMethods')]
    public function test_invalid_state_declarations_name_the_method_and_cause(AgentState $state, string $message): void
    {
        $this->expectException(InvalidStateMethod::class);
        $this->expectExceptionMessage($message);

        new StateMethodRegistry()->forState($state::class);
    }

    /**
     * @return iterable<string, array{AgentState, string}>
     */
    public static function invalidMethods(): iterable
    {
        yield 'event name' => [
            new class extends AgentState
            {
                public function isWaitingOnAgent(): bool
                {
                    return false;
                }
                public function onTaskStart(TaskStarted $event): null
                {
                    return null;
                }
            },
            '::onTaskStart must be named onTaskStarted.',
        ];
        yield 'non-concrete parameter' => [
            new class extends AgentState
            {
                public function isWaitingOnAgent(): bool
                {
                    return false;
                }
                public function onTaskStarted(Event $event): null
                {
                    return null;
                }
            },
            '::onTaskStarted must be a public instance method with one required Event.',
        ];
        yield 'static method' => [
            new class extends AgentState
            {
                public function isWaitingOnAgent(): bool
                {
                    return false;
                }
                public static function onTaskStarted(TaskStarted $event): null
                {
                    return null;
                }
            },
            '::onTaskStarted must be a public instance method with one required Event.',
        ];
        yield 'nullable answer' => [
            new class extends AgentState
            {
                public function isWaitingOnAgent(): bool
                {
                    return false;
                }
                public function onTaskStarted(TaskStarted $event): StateReplyDecision|null
                {
                    return null;
                }
            },
            '::onTaskStarted must return void or what a hook returns',
        ];
        yield 'array answer' => [
            new class extends AgentState
            {
                public function isWaitingOnAgent(): bool
                {
                    return false;
                }
                /**
                 * @return list<StateReplyDecision>
                 */
                public function onTaskStarted(TaskStarted $event): array
                {
                    return [StateReplyDecision::delegate()];
                }
            },
            '::onTaskStarted must declare several answers as a Generator',
        ];
    }

    public function test_an_event_method_can_reply_with_a_command_or_a_delegate_decision(): void
    {
        $state = new class extends AgentState
        {
            public function isWaitingOnAgent(): bool
            {
                return false;
            }

            public function onTaskStarted(TaskStarted $event): UnlinkRecordsCommand|StateReplyDecision
            {
                return StateReplyDecision::delegate();
            }
        };

        $this->assertArrayHasKey(TaskStarted::class, new StateMethodRegistry()->eventsOf($state::class));
    }

    public function test_an_event_method_can_reply_with_a_state_to_push(): void
    {
        $state = new class extends AgentState
        {
            public function isWaitingOnAgent(): bool
            {
                return false;
            }

            public function onTaskStarted(TaskStarted $event): AgentState|StateReplyDecision
            {
                return StateReplyDecision::delegate();
            }
        };

        $this->assertArrayHasKey(TaskStarted::class, new StateMethodRegistry()->eventsOf($state::class));
    }

    #[DataProviderExternal(HookInputCatalogue::class, 'dataSets')]
    public function test_the_base_state_passes_each_hook(string $hook): void
    {
        $input = HookInputCatalogue::of($hook);

        $expected = StateReplyDecision::delegate();
        $actual = $input->replyBy(new class extends AgentState
        {
            public function isWaitingOnAgent(): bool
            {
                return false;
            }
        });
        $this->assertEquals($expected, $actual);
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }
}
