<?php

declare(strict_types=1);

namespace App\States;

use App\Bus\Results\ChildCommands;
use App\Bus\Results\HandlerResult;
use App\Bus\Results\ResultFrames;
use App\Projects\CurrentProject;
use App\States\Data\StackTarget;

/**
 * Drives the lifecycle moments of a change to a stack, under the target agent's project and inside the open unit:
 * each moment's onEnter, onResume or onExit answer goes through the answer frame once; the caller saves the frames
 * after, with the changed values.
 */
final readonly class MomentReplies
{
    public function __construct(
        private CurrentProject $projects,
        private ResultFrames $frames,
        private ChildCommands $children,
    ) {}

    public function drive(StackTarget $target, StackSnapshot $before, AgentStack $after): void
    {
        $this->projects->forTarget($target, function () use ($target, $before, $after): void {
            foreach ($before->momentsOf($after) as $moment) {
                foreach ($moment->selections() as $selection) {
                    $origin = new MomentReplyOrigin(
                        $selection->receiver,
                        $selection->method->name,
                        $target,
                        $this->children,
                    );

                    HandlerResult::drive($this->frames->forOrigin($origin), $selection->replyMoment());
                }
            }
        });
    }
}
