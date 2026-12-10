<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Bus\Results\ChildCommandDeclaration;
use App\Deprecated\Bus\Results\HandlerResult;
use App\Deprecated\Bus\Results\ResultFrameFactory;
use App\Deprecated\Projects\CurrentProject;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\StackSnapshot;
use App\Deprecated\States\AgentStack;
use App\Deprecated\States\MomentReplyOrigin;

/**
 * Drives the lifecycle moments of a change to a stack, under the target agent's project and inside the open unit:
 * each moment's onEnter, onResume or onExit answer goes through the answer frame once; the caller saves the frames
 * after, with the changed values.
 *
 * @deprecated
 */
final readonly class MomentReplyDriver
{
    public function __construct(
        private CurrentProject $projects,
        private ResultFrameFactory $frames,
        private ChildCommandDeclaration $children,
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
