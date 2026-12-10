<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\States\Engine\Enums\StackMoment;
use App\Deprecated\States\Frames\Frame;
use App\Deprecated\States\AgentStack;
use App\Deprecated\States\FrameMoment;

/**
 * Which frames a stack held and which of them were live before a change, so the change's lifecycle moments can be
 * read once it is made: the frames that went live, the frames that stopped being live and the frame that is the
 * live top again.
 *
 * @deprecated
 */
final readonly class StackSnapshot
{
    /**
     * @param  list<string>  $frameIds
     * @param  array<string, Frame>  $liveFrames  by frame id
     */
    public function __construct(
        private array $frameIds,
        private array $liveFrames,
        private string $topId,
    ) {}

    /**
     * The frames of the changed stack and their moments, in the order they run: exits, then entries, then the resume.
     *
     * @return list<FrameMoment>
     */
    public function momentsOf(AgentStack $after): array
    {
        $liveAfter = $this->liveFramesOf($after);

        $moments = $this->entriesAndExits($liveAfter);

        $top = $after->top();

        if ($this->hasLiftedFrame($top)) {
            $moments[] = new FrameMoment($top, StackMoment::Resume);
        }

        return $moments;
    }

    /** @return array<string, Frame> */
    private function liveFramesOf(AgentStack $after): array
    {
        $liveAfter = [];

        foreach ($after->frames() as $frame) {
            if ($frame->isLive()) {
                $liveAfter[$frame->id] = $frame;
            }
        }

        return $liveAfter;
    }

    /**
     * @param  array<string, Frame>  $liveAfter
     * @return list<FrameMoment>
     */
    private function entriesAndExits(array $liveAfter): array
    {
        $moments = [];

        foreach ($this->liveFrames as $id => $frame) {
            if (! $this->hasLiveFrame($liveAfter, $id)) {
                $moments[] = new FrameMoment($frame, StackMoment::Exit);
            }
        }

        foreach ($liveAfter as $id => $frame) {
            if (! $this->hasPreviousFrame($id)) {
                $moments[] = new FrameMoment($frame, StackMoment::Enter);
            }
        }

        return $moments;
    }

    private function hasLiftedFrame(Frame $top): bool
    {
        return $top->id !== $this->topId && in_array($top->id, $this->frameIds, true);
    }

    /** @param  array<array-key, mixed>  $after */
    private function hasLiveFrame(array $after, string $id): bool
    {
        return isset($after[$id]);
    }

    private function hasPreviousFrame(string $id): bool
    {
        return in_array($id, $this->frameIds, true);
    }
}
