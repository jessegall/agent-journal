<?php

declare(strict_types=1);

namespace Tests\Unit\Bus;

use App\Bus\Answers\AfterCommit;
use App\Bus\Answers\AnswerFrame;
use App\Bus\Answers\AnswerWork;
use App\Bus\Answers\HandlerAnswer;
use App\Bus\Enums\AnswerSlot;
use App\Bus\EventUnit;
use App\Bus\Exceptions\HandlerAnswerRefused;
use App\Contracts\Events\Event;
use App\Events\Inboxes\InboxOpened;
use App\Stacks\AgentState;
use App\Support\Decisions\Decision;
use Generator;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Fixtures\Bus\Answers\StandInOrigin;
use Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand;

/**
 * AnswerFrame::accept tells every part apart in one place: a returned, yielded or terminal command gives the same
 * reply; then() work waits for the attempt's end; AfterCommit and a plain fact take the same place in the ordered
 * stream; a part its slot does not take is refused, naming the method and the part's type; a failed yielded child is
 * thrown back at its yield; and the attempt refuses the part past its limit.
 */
final class AnswerFrameTest extends TestCase
{
    private const string REPLY = 'note-1';

    private EventUnit $unit;

    private AnswerWork $work;

    private StandInOrigin $origin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->unit = new EventUnit();
        $this->work = new AnswerWork($this->unit);
        $this->origin = new StandInOrigin(true, fn () => self::REPLY);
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
        $answer = $this->drive(HandlerAnswer::of('queued')->then(new WriteNoteCommand('later')));

        $this->assertSame(['queued', []], [$answer, $this->origin->ran]);
        $this->assertTrue($this->work->runNextCommand());
        $this->assertCount(1, $this->origin->ran);
        $this->assertFalse($this->work->runNextCommand());
    }

    public function test_after_commit_and_a_plain_fact_take_their_place_in_the_one_stream(): void
    {
        $wrapped = new InboxOpened('wrapped');
        $plain = new InboxOpened('plain');

        $reply = $this->drive((function () use ($wrapped, $plain): Generator {
            $sent = yield new AfterCommit($wrapped);
            yield $plain;

            return $sent;
        })());

        $this->assertNull($reply);
        $this->assertSame([$wrapped, $plain], $this->staged());
        $this->assertSame([$wrapped, $plain], $this->origin->allowed);
    }

    public function test_a_fact_or_a_command_in_the_business_slot_is_refused_naming_method_and_type(): void
    {
        $fact = $this->refusal(HandlerAnswer::of(new AfterCommit(new InboxOpened('inbox'))));
        $command = $this->refusal(HandlerAnswer::of(new WriteNoteCommand('result')));

        $this->assertSame(
            [[StandInOrigin::METHOD, AfterCommit::class], [StandInOrigin::METHOD, WriteNoteCommand::class]],
            [[$fact->method, $fact->partType], [$command->method, $command->partType]],
        );
        $this->assertSame([], $this->staged());
    }

    public function test_a_hook_cannot_return_a_business_result(): void
    {
        $this->origin = new StandInOrigin(false, fn () => self::REPLY);

        $refused = $this->refusal(HandlerAnswer::of('result'));

        $this->assertSame(HandlerAnswer::class, $refused->partType);
    }

    public function test_an_array_of_effects_is_refused_yielded_or_declared(): void
    {
        $yielded = $this->refusal((function (): Generator {
            yield [new WriteNoteCommand('one'), new WriteNoteCommand('two')];
        })());
        $declared = $this->refusal(HandlerAnswer::of('result')->then([new WriteNoteCommand('one')]));

        $this->assertSame(['array', 'array'], [$yielded->partType, $declared->partType]);
        $this->assertSame([], $this->origin->ran);
    }

    public function test_a_scalar_yielded_as_work_is_refused_and_a_yielded_null_is_no_effect(): void
    {
        $scalar = $this->refusal((function (): Generator {
            yield 'not work';
        })());
        $nothing = $this->drive((function (): Generator {
            yield null;

            return 'done';
        })());

        $this->assertSame(['string', 'done'], [$scalar->partType, $nothing]);
    }

    public function test_a_hook_decision_is_recorded_when_yielded_and_refused_as_deferred_work(): void
    {
        $decision = Decision::allow();

        $this->drive((function () use ($decision): Generator {
            yield $decision;
        })());
        $deferred = $this->refusal(HandlerAnswer::of('result')->then(Decision::allow()));

        $this->assertSame([[$decision], Decision::class], [$this->origin->controls, $deferred->partType]);
    }

    public function test_a_yielded_state_is_queued_for_its_push(): void
    {
        $state = $this->createStub(AgentState::class);

        $this->drive((function () use ($state): Generator {
            yield $state;
        })());

        $this->assertSame($state, $this->work->takeNextPush()?->state);
        $this->assertNull($this->work->takeNextPush());
    }

    public function test_a_failed_yielded_child_is_thrown_back_at_its_yield_and_caught_there(): void
    {
        $failure = new RuntimeException('the child failed');
        $this->origin = new StandInOrigin(true, fn () => throw $failure);

        $caught = $this->drive((function (): Generator {
            try {
                yield new WriteNoteCommand('fails');
            } catch (RuntimeException $failed) {
                return $failed;
            }

            return null;
        })());

        $this->assertSame($failure, $caught);
    }

    public function test_a_generator_with_no_yield_gives_its_terminal_once(): void
    {
        $answer = $this->drive((function (): Generator {
            yield from [];

            return 'terminal';
        })());

        $this->assertSame('terminal', $answer);
    }

    public function test_the_attempt_refuses_the_part_past_its_limit(): void
    {
        $frame = $this->frame();

        for ($part = 1; $part <= AnswerWork::MOST_PARTS_PER_ATTEMPT; $part++) {
            $frame->accept(null, AnswerSlot::Yielded);
        }

        $this->expectException(HandlerAnswerRefused::class);

        $frame->accept(null, AnswerSlot::Yielded);
    }

    private function drive(mixed $returned): mixed
    {
        return HandlerAnswer::drive($this->frame(), $returned);
    }

    private function refusal(mixed $returned): HandlerAnswerRefused
    {
        try {
            $this->drive($returned);
        } catch (HandlerAnswerRefused $refused) {
            return $refused;
        }

        $this->fail('The part was not refused.');
    }

    private function frame(): AnswerFrame
    {
        return new AnswerFrame($this->origin, $this->work);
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
