<?php

declare(strict_types=1);

namespace Tests\Unit\States;

use App\Bus\Answers\AfterCommit;
use App\Bus\Exceptions\HandlerAnswerRefused;
use App\Drivers\Hooks\Enums\AnswerType;
use App\Events\Inboxes\InboxOpened;
use App\States\AgentState;
use App\States\Decisions\ContextLine;
use App\States\Exceptions\HookAnswerRefused;
use App\States\HookAnswerOrigin;
use App\Support\Decisions\Decision;
use App\Values\AgentText;
use App\Values\StackTarget;
use ArrayIterator;
use Generator;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand;
use Throwable;

/**
 * A hook's answer is the same whether a part is returned or yielded: one decision, delegate unless given, lines and
 * effects in order, a plain fact and an AfterCommit alike, and a push may follow a denial. A second decision, an allow
 * and an array are refused, and a traversable that is no generator is read as one.
 */
final class HookAnswerOriginTest extends TestCase
{
    private const string STATE = 'TestState';

    private const string HOOK = 'onPreToolUse';

    public function test_a_returned_and_a_yielded_decision_give_the_same_answer(): void
    {
        $returned = $this->answer(Decision::deny('no'));
        $yielded = $this->answer((function (): Generator {
            yield Decision::deny('no');
        })());

        $this->assertEquals($returned->decision(), $yielded->decision());
        $this->assertSame(AnswerType::Deny, $yielded->decision()->get()->answerType());
    }

    public function test_nothing_answered_gives_no_decision(): void
    {
        $this->assertTrue($this->answer(null)->decision()->isEmpty());
    }

    public function test_a_plain_fact_and_an_after_commit_give_the_same_effects_in_order(): void
    {
        $fact = new InboxOpened('inbox');
        $command = new WriteNoteCommand('note');

        $plain = $this->answer((function () use ($fact, $command): Generator {
            yield $fact;

            yield $command;
        })());
        $wrapped = $this->answer((function () use ($fact, $command): Generator {
            yield new AfterCommit($fact);

            yield $command;
        })());

        $this->assertSame([$fact, $command], $plain->effects());
        $this->assertSame([$fact, $command], $wrapped->effects());
    }

    public function test_a_push_and_a_line_can_follow_a_denial(): void
    {
        $state = $this->createStub(AgentState::class);
        $line = new ContextLine(AgentText::of('texts.line'));

        $answer = $this->answer((function () use ($state, $line): Generator {
            yield Decision::deny('no');

            yield $state;

            yield $line;
        })());

        $this->assertSame(
            [AnswerType::Deny, [$state], [$line]],
            [$answer->decision()->get()->answerType(), $answer->pushes(), $answer->lines()],
        );
    }

    public function test_a_second_decision_and_an_allow_are_refused(): void
    {
        $this->assertThrows(fn () => $this->answer((function (): Generator {
            yield Decision::delegate();

            yield Decision::deny('no');
        })()), HookAnswerRefused::class);
        $this->assertThrows(fn () => $this->answer(Decision::allow()), HookAnswerRefused::class);
    }

    public function test_an_array_is_refused_returned_or_yielded(): void
    {
        $this->assertThrows(fn () => $this->answer([Decision::deny('no')]), HookAnswerRefused::class);
        $this->assertThrows(fn () => $this->answer((function (): Generator {
            yield [Decision::deny('no')];
        })()), HandlerAnswerRefused::class);
    }

    public function test_a_traversable_that_is_no_generator_is_read_as_one(): void
    {
        $answer = $this->answer(new ArrayIterator([new InboxOpened('inbox'), Decision::deny('no')]));

        $this->assertSame(AnswerType::Deny, $answer->decision()->get()->answerType());
        $this->assertCount(1, $answer->effects());
    }

    private function answer(mixed $returned): HookAnswerOrigin
    {
        return HookAnswerOrigin::answering($returned, self::STATE, self::HOOK, new StackTarget('agent', 'session'));
    }

    /**
     * @param  class-string<Throwable>  $expected
     */
    private function assertThrows(callable $work, string $expected): void
    {
        try {
            $work();
        } catch (Throwable $thrown) {
            $this->assertInstanceOf($expected, $thrown);

            return;
        }

        $this->fail("Nothing was thrown; expected {$expected}.");
    }
}
