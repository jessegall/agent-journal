<?php

declare(strict_types=1);

namespace Tests\Unit\Bus;

use App\Bus\Answers\AnswerFrame;
use App\Bus\Answers\AnswerWork;
use App\Bus\Enums\AnswerSlot;
use App\Bus\EventUnit;
use App\Stacks\AgentState;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Bus\Answers\RecordingStatePushes;
use Tests\Fixtures\Bus\Answers\StandInOrigin;

/**
 * The attempt's pushes are prepared one per turn in the order they were given, the second above the first, and then
 * saved one per turn; with none left both steps answer that they did nothing.
 */
final class AnswerWorkPushesTest extends TestCase
{
    public function test_pushes_are_prepared_in_their_order_and_then_saved(): void
    {
        $work = AnswerWork::of(new EventUnit());
        $frame = new AnswerFrame(new StandInOrigin(false, fn () => null), $work);
        $first = $this->createStub(AgentState::class);
        $second = $this->createStub(AgentState::class);
        $frame->accept($first, AnswerSlot::Yielded);
        $frame->accept($second, AnswerSlot::Yielded);
        $pushes = new RecordingStatePushes();

        $prepared = [$work->prepareNextPush($pushes), $work->prepareNextPush($pushes), $work->prepareNextPush($pushes)];
        $saved = [
            $work->persistNextPreparedPush($pushes),
            $work->persistNextPreparedPush($pushes),
            $work->persistNextPreparedPush($pushes),
        ];

        $this->assertSame([true, true, false], $prepared);
        $this->assertSame([$first, $second], $pushes->prepared);
        $this->assertSame([true, true, false], $saved);
    }
}
