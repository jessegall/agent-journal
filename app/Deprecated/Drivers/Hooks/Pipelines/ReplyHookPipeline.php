<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\Pipelines;

use App\Deprecated\Bus\Contracts\PipelineDefinition;
use App\Deprecated\Bus\Pipelines\Support\Step;
use App\Deprecated\Drivers\Hooks\CallStages\HookCallStage;
use App\Deprecated\Drivers\Hooks\CallStages\WalkedCall;
use App\Deprecated\Drivers\Hooks\DriverReply;
use App\Deprecated\Drivers\Hooks\Pipes\Answer\ComposeForeground;
use App\Deprecated\Drivers\Hooks\Pipes\Answer\FindReplay;
use App\Deprecated\Drivers\Hooks\Pipes\Answer\HandOverWaitingMessage;
use App\Deprecated\Drivers\Hooks\Pipes\Answer\KeepMessagesAndRequestTurn;
use App\Deprecated\Drivers\Hooks\Pipes\Answer\LockStack;
use App\Deprecated\Drivers\Hooks\Pipes\Answer\PrepareCall;
use App\Deprecated\Drivers\Hooks\Pipes\Answer\PublishHookEffect;
use App\Deprecated\Drivers\Hooks\Pipes\Answer\RecordRunningTool;
use App\Deprecated\Drivers\Hooks\Pipes\Answer\RenderReply;
use App\Deprecated\Drivers\Hooks\Pipes\Answer\RestoreStack;
use App\Deprecated\Drivers\Hooks\Pipes\Answer\SaveCall;
use App\Deprecated\Drivers\Hooks\Pipes\Answer\WalkStack;

/**
 * Answers one hook call inside its stack transaction: lock the stack, leave with a recorded reply, prepare the call,
 * restore and walk the stack, keep or hand over the states' messages, record the running tool, settle the frames'
 * lifecycle, render the reply and save it with the stack.
 *
 * @implements PipelineDefinition<HookCallStage, DriverReply>
 *
 * @deprecated
 */
final readonly class ReplyHookPipeline implements PipelineDefinition
{
    /**
     * The trusted work the answer's pipes run their commands as.
     */
    public const string WORK = 'hook answer';

    public string $input = HookCallStage::class;

    public string $output = DriverReply::class;

    public function pipes(): array
    {
        return [
            LockStack::class,
            FindReplay::class,
            PrepareCall::class,
            RestoreStack::class,
            WalkStack::class,
            Step::conditional(
                fn (WalkedCall $walked) => $walked->leavesMessagesWithIdleAgent(),
                then: KeepMessagesAndRequestTurn::class,
                else: HandOverWaitingMessage::class,
            ),
            RecordRunningTool::class,
            PublishHookEffect::class,
            ComposeForeground::class,
            RenderReply::class,
            SaveCall::class,
        ];
    }
}
