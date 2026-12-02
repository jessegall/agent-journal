<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Pipelines;

use App\Bus\Contracts\PipelineDefinition;
use App\Drivers\Hooks\CallStages\HookCallStage;
use App\Drivers\Hooks\CallStages\WalkedCall;
use App\Drivers\Hooks\DriverReply;
use App\Drivers\Hooks\Pipes\Answer\ComposeForeground;
use App\Drivers\Hooks\Pipes\Answer\FindReplay;
use App\Drivers\Hooks\Pipes\Answer\HandOverWaitingMessages;
use App\Drivers\Hooks\Pipes\Answer\KeepMessagesAndRequestTurn;
use App\Drivers\Hooks\Pipes\Answer\LockStack;
use App\Drivers\Hooks\Pipes\Answer\PrepareCall;
use App\Drivers\Hooks\Pipes\Answer\PublishHookEffects;
use App\Drivers\Hooks\Pipes\Answer\RecordRunningTool;
use App\Drivers\Hooks\Pipes\Answer\RenderReply;
use App\Drivers\Hooks\Pipes\Answer\RestoreStack;
use App\Drivers\Hooks\Pipes\Answer\SaveCall;
use App\Drivers\Hooks\Pipes\Answer\WalkStack;
use App\Support\Pipelines\Support\Step;

/**
 * Answers one hook call inside its stack transaction: lock the stack, leave with a recorded reply, prepare the call,
 * restore and walk the stack, keep or hand over the states' messages, record the running tool, settle the frames'
 * lifecycle, render the reply and save it with the stack.
 *
 * @implements PipelineDefinition<HookCallStage, DriverReply>
 */
final readonly class AnswerHookPipeline implements PipelineDefinition
{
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
                else: HandOverWaitingMessages::class,
            ),
            RecordRunningTool::class,
            PublishHookEffects::class,
            ComposeForeground::class,
            RenderReply::class,
            SaveCall::class,
        ];
    }
}
