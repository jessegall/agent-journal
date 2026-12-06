<?php

declare(strict_types=1);

namespace Tests\Unit\Bus;

use App\Bus\Effects\EffectStack;
use App\Bus\Enums\ResultSlot;
use App\Bus\EventUnit;
use App\Bus\Results\ResultFrame;
use App\Bus\Results\ResultWork;
use App\States\AgentState;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Bus\Answers\MockOrigin;
use Tests\Fixtures\Bus\Answers\RecordingStatePushOwner;

/**
 * The attempt's pushes are prepared one per turn in the order they were given, the second above the first, and then
 * saved one per turn; with none left both steps answer that they did nothing.
 */
final class ReplyWorkPushesTest extends TestCase
{
    public function test_pushes_are_prepared_in_their_order_and_then_saved(): void
    {
        $work = ResultWork::of(new EventUnit(), new EffectStack());
        $frame = new ResultFrame(new MockOrigin(false, fn () => null), $work);
        $first = $this->createStub(AgentState::class);
        $second = $this->createStub(AgentState::class);
        $frame->accept($first, ResultSlot::Yielded);
        $frame->accept($second, ResultSlot::Yielded);
        $pushes = new RecordingStatePushOwner();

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
