<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Bus;

use App\Deprecated\Bus\Contracts\ChildOperation;
use App\Deprecated\Bus\Enums\ResultSlot;
use App\Deprecated\Bus\EventUnit;
use App\Deprecated\Bus\Exceptions\HandlerResultRefused;
use App\Deprecated\Bus\Jobs\DeliverPendingFact;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Bus\Results\HandlerResult;
use App\Deprecated\Bus\Results\ResultFrame;
use App\Deprecated\Bus\Results\ResultWork;
use App\Inboxes\Events\InboxOpened;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Decisions\StateReplyDecision;
use Generator;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Fixtures\Bus\Answers\MockOrigin;
use Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand;

/**
 * ResultFrame::accept takes every part in one place: any child gives the same reply, then() waits for the attempt's
 * end, AfterCommit and a fact share the ordered stream, a part its slot refuses names method and type, a failed child
 * is thrown back at its yield, and the part past the limit is refused.
 */
final class ReplyFrameTest extends TestCase
{
    private const string REPLY = 'note-1';

    private EventUnit $unit;

    private ResultWork $work;

    private MockOrigin $origin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->unit = new EventUnit();
        $this->work = ResultWork::of($this->unit);
        $this->origin = new MockOrigin(true, fn () => self::REPLY);
    }

    public function test_a_returned_a_yielded_and_a_terminal_command_give_the_same_reply(): void
    {
        $returned = $this->drive(new WriteNoteCommand('returned'));

        $yielded = $this->drive((function (): Generator {
            return yield new WriteNoteCommand('yielded');
        })());
        $terminal = $this->drive((function (): Generator {
            yield from [];
            return new WriteNoteCommand('terminal');
        })());

        $this->assertSame([self::REPLY, self::REPLY, self::REPLY], [$returned, $yielded, $terminal]);
        $this->assertCount(3, $this->origin->ran);
    }

    public function test_then_work_waits_for_the_attempts_end_and_the_result_comes_first(): void
    {
        $reply = $this->drive(HandlerResult::of('queued')->then(new WriteNoteCommand('later')));

        $this->assertSame(['queued', []], [$reply, $this->origin->ran]);
        $this->assertTrue($this->work->runNextCommand());
        $this->assertCount(1, $this->origin->ran);
        $this->assertFalse($this->work->runNextCommand());
    }

    public function test_after_commit_and_a_plain_fact_take_their_turn_in_the_one_stream(): void
    {
        $wrapped = new InboxOpened('wrapped');
        $plain = new InboxOpened('plain');

        $returned = (function () use ($wrapped, $plain): Generator {
            $sent = yield new AfterCommit($wrapped);
            yield $plain;
            return $sent;
        })();

        $reply = $this->drive($returned);

        $this->assertNull($reply);
        $this->assertSame([$wrapped, $plain], $this->staged());
        $this->assertSame([$wrapped, $plain], $this->origin->allowed);
    }

    public function test_a_child_declared_after_commit_waits_for_publication(): void
    {
        $this->drive(new AfterCommit(new WriteNoteCommand('later')));

        $this->assertFalse($this->work->runNextCommand());
        $this->assertSame([], $this->origin->ran);

        [$child] = $this->unit->takeDeferredWork();
        $this->assertInstanceOf(ChildOperation::class, $child);
        $this->assertSame(self::REPLY, $child->execute());
        $this->assertSame([], $this->unit->takeDeferredWork());
    }

    public function test_a_job_waits_for_publication_and_is_discarded_on_rollback(): void
    {
        $job = new DeliverPendingFact([]);
        $effect = new AfterCommit($job);
        $this->drive($effect);
        $this->assertFalse($this->work->runNextCommand());
        $this->assertSame([$job], $this->unit->takeDeferredWork());

        $this->drive($effect);
        $this->unit->erase();

        $this->assertSame([], $this->unit->takeDeferredWork());
    }

    public function test_a_rolled_back_unit_discards_its_after_commit_commands(): void
    {
        $this->drive(new AfterCommit(new WriteNoteCommand('rolled-back')));
        $this->unit->erase();

        $this->assertSame([], $this->unit->takeDeferredWork());
        $this->assertSame([], $this->origin->ran);
    }

    public function test_a_fact_or_a_command_in_the_business_slot_is_refused_naming_method_and_type(): void
    {
        $fact = $this->refusal(HandlerResult::of(new AfterCommit(new InboxOpened('inbox'))));
        $command = $this->refusal(HandlerResult::of(new WriteNoteCommand('result')));

        $this->assertSame(
            [[MockOrigin::METHOD, AfterCommit::class], [MockOrigin::METHOD, WriteNoteCommand::class]],
            [[$fact->method, $fact->pieceType], [$command->method, $command->pieceType]],
        );
        $this->assertSame([], $this->staged());
    }

    public function test_a_hook_cannot_return_a_business_result(): void
    {
        $this->origin = new MockOrigin(false, fn () => self::REPLY);

        $refused = $this->refusal(HandlerResult::of('result'));

        $this->assertSame(HandlerResult::class, $refused->pieceType);
    }

    public function test_an_array_of_effects_is_refused_yielded_or_declared(): void
    {
        $returned = (function (): Generator {
            yield [new WriteNoteCommand('one'), new WriteNoteCommand('two')];
        })();

        $yielded = $this->refusal($returned);
        $declared = $this->refusal(HandlerResult::of('result')->then([new WriteNoteCommand('one')]));

        $this->assertSame(['array', 'array'], [$yielded->pieceType, $declared->pieceType]);
        $this->assertSame([], $this->origin->ran);
    }

    public function test_a_scalar_yielded_as_work_is_refused_and_a_yielded_null_is_no_effect(): void
    {
        $returned = (function (): Generator {
            yield 'not work';
        })();

        $scalar = $this->refusal($returned);

        $nothing = $this->drive((function (): Generator {
            yield null;
            return 'done';
        })());

        $this->assertSame(['string', 'done'], [$scalar->pieceType, $nothing]);
    }

    public function test_a_hook_decision_is_recorded_when_yielded_and_refused_as_deferred_work(): void
    {
        $decision = StateReplyDecision::allow();

        $returned = (function () use ($decision): Generator {
            yield $decision;
        })();

        $this->drive($returned);
        $deferred = $this->refusal(HandlerResult::of('result')->then(StateReplyDecision::allow()));

        $this->assertSame([[$decision], StateReplyDecision::class], [$this->origin->controls, $deferred->pieceType]);
    }

    public function test_a_yielded_state_is_queued_for_its_push(): void
    {
        $state = $this->createStub(AgentState::class);

        $returned = (function () use ($state): Generator {
            yield $state;
        })();

        $this->drive($returned);

        $this->assertSame($state, $this->work->takeNextPush()?->state);
        $this->assertNull($this->work->takeNextPush());
    }

    public function test_a_failed_yielded_child_is_thrown_back_at_its_yield_and_caught_there(): void
    {
        $failure = new RuntimeException('the child failed');
        $this->origin = new MockOrigin(true, fn () => throw $failure);

        $returned = (function (): Generator {
            try {
                yield new WriteNoteCommand('fails');
            } catch (RuntimeException $failed) {
                return $failed;
            }
            return null;
        })();

        $caught = $this->drive($returned);

        $this->assertSame($failure, $caught);
    }

    public function test_a_generator_with_no_yield_gives_its_terminal_once(): void
    {
        $returned = (function (): Generator {
            yield from [];
            return 'terminal';
        })();

        $reply = $this->drive($returned);

        $this->assertSame('terminal', $reply);
    }

    public function test_the_attempt_refuses_the_piece_past_its_limit(): void
    {
        $frame = $this->frame();

        for ($piece = 1; $piece <= ResultWork::PIECES_PER_ATTEMPT_LIMIT; $piece++) {
            $frame->accept(null, ResultSlot::Yielded);
        }

        $this->expectException(HandlerResultRefused::class);

        $frame->accept(null, ResultSlot::Yielded);
    }

    private function drive(mixed $returned): mixed
    {
        return HandlerResult::drive($this->frame(), $returned);
    }

    private function refusal(mixed $returned): HandlerResultRefused
    {
        try {
            $this->drive($returned);
        } catch (HandlerResultRefused $refused) {
            return $refused;
        }

        $this->fail('The part was not refused.');
    }

    private function frame(): ResultFrame
    {
        return new ResultFrame($this->origin, $this->work);
    }

    /**
     * @return list<Event>
     */
    private function staged(): array
    {
        $staged = [];

        while ($this->unit->hasPending()) {
            $staged[] = $this->unit->takePending()->event;
        }

        return $staged;
    }
}
