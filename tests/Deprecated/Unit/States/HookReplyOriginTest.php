<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\States;

use App\Deprecated\Bus\Contracts\ChildOperation;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Exceptions\HandlerResultRefused;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Inboxes\Events\InboxOpened;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Behaviors\Behaviour;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Decisions\ContextLine;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\Exceptions\HookReplyRefused;
use App\Deprecated\States\HookReplyOrigin;
use App\Deprecated\States\KeptChild;
use ArrayIterator;
use Generator;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand;
use Throwable;

/**
 * A hook's answer is the same whether a part is returned or yielded: one decision, delegate unless given, lines and
 * effects in order. A state may push and a behavior may explicitly allow.
 */
final class HookReplyOriginTest extends TestCase
{
    private const string HOOK = 'onPreToolUse';

    public function test_a_returned_and_a_yielded_decision_give_the_same_reply(): void
    {
        $returned = $this->reply(StateReplyDecision::deny('no'));

        $yielded = $this->reply((function (): Generator {
            yield StateReplyDecision::deny('no');
        })());

        $this->assertEquals($returned->decision(), $yielded->decision());
        $this->assertSame(ReplyType::Deny, $yielded->decision()->get()->replyType());
    }

    public function test_nothing_replied_gives_no_decision(): void
    {
        $this->assertTrue($this->reply(null)->decision()->isEmpty());
    }

    public function test_a_plain_fact_and_an_after_commit_give_the_same_effects_in_order(): void
    {
        $fact = new InboxOpened('inbox');
        $command = new WriteNoteCommand('note');

        $returned = (function () use ($fact, $command): Generator {
            yield $fact;
            yield $command;
        })();

        $plain = $this->reply($returned);

        $wrapped = $this->reply((function () use ($fact, $command): Generator {
            yield new AfterCommit($fact);
            yield $command;
        })());

        $this->assertSame([$fact, $command], $plain->effects());
        $this->assertSame([$fact, $command], $wrapped->effects());
    }

    public function test_a_push_and_a_line_can_follow_a_denial(): void
    {
        $state = $this->createStub(AgentState::class);
        $line = new ContextLine('texts.line');

        $returned = (function () use ($state, $line): Generator {
            yield StateReplyDecision::deny('no');
            yield $state;
            yield $line;
        })();

        $reply = $this->reply($returned);

        $this->assertSame(
            [ReplyType::Deny, [$state], [$line]],
            [$reply->decision()->get()->replyType(), $reply->pushes(), $reply->lines()],
        );
    }

    public function test_a_second_decision_is_refused(): void
    {
        $this->assertReplyRefused(fn () => $this->reply((function (): Generator {
            yield StateReplyDecision::delegate();
            yield StateReplyDecision::deny('no');
        })()), HookReplyRefused::class);
    }

    public function test_a_behaviour_cannot_push_a_state(): void
    {
        $behaviour = new class extends Behaviour {};
        $state = $this->createStub(AgentState::class);
        $target = new StackTarget('agent', 'session');

        $this->expectException(HandlerResultRefused::class);

        HookReplyOrigin::replying($state, $behaviour, self::HOOK, $target, self::keptChild(...));
    }

    public function test_an_array_is_refused_returned_or_yielded(): void
    {
        $this->assertReplyRefused(fn () => $this->reply([StateReplyDecision::deny('no')]), HookReplyRefused::class);

        $this->assertReplyRefused(fn () => $this->reply((function (): Generator {
            yield [StateReplyDecision::deny('no')];
        })()), HandlerResultRefused::class);
    }

    public function test_a_traversable_that_is_no_generator_is_refused(): void
    {
        $this->assertReplyRefused(
            fn () => $this->reply(new ArrayIterator([new InboxOpened('inbox'), StateReplyDecision::deny('no')])),
            HookReplyRefused::class,
        );
    }

    private function reply(mixed $returned): HookReplyOrigin
    {
        $state = new class extends AgentState {};
        $target = new StackTarget('agent', 'session');

        return HookReplyOrigin::replying($returned, $state, self::HOOK, $target, self::keptChild(...));
    }

    /**
     * @param  class-string<Throwable>  $expected
     */
    private function assertReplyRefused(callable $work, string $expected): void
    {
        try {
            $work();
        } catch (Throwable $thrown) {
            $this->assertInstanceOf($expected, $thrown);

            return;
        }

        $this->fail("Nothing was thrown; expected {$expected}.");
    }

    /**
     * The states these tests drive yield no command their reply needs, so a declared child only keeps its command.
     *
     * @param  Command<mixed>  $command
     */
    private static function keptChild(string $origin, Command $command): ChildOperation
    {
        return new KeptChild(static fn (): null => null);
    }
}
