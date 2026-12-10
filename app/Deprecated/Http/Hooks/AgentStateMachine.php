<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Hooks;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Agents\Hooks\Exceptions\HookDeadlineExpired;
use App\Deprecated\Bus\Contracts\PipelineRunner;
use App\Deprecated\Drivers\Hooks\CallStages\HookCallStage;
use App\Deprecated\Drivers\Hooks\DriverCapability;
use App\Deprecated\Drivers\Hooks\DriverReply;
use App\Deprecated\Drivers\Hooks\NativeHookObservation;
use App\Deprecated\Drivers\Hooks\Pipelines\ReplyHookPipeline;
use App\Deprecated\Drivers\Hooks\StateEvents\StateEventActivity;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\HookReply;
use App\Deprecated\States\IncomingWorkRegistry;
use App\Deprecated\States\StackAccess;
use App\Deprecated\States\StackTransaction;
use App\Deprecated\Support\StackOperationDeadline;
use Closure;

/**
 * Answers one hook call: accepts the incoming work, then runs ReplyHookPipeline in one admitted stack transaction.
 * A call answered before leaves that transaction with its recorded reply, and nothing is kept when any step fails.
 *
 * @deprecated
 */
final readonly class AgentStateMachine
{
    public function __construct(
        private StackTransaction $transaction,
        private StackAccess $access,
        private IncomingWorkRegistry $incomingWork,
        private PipelineRunner $pipelines,
        private StateEventActivity $eventActivity,
    ) {}

    /**
     * @param  Closure(HookReply, AgentTextRenderer): DriverReply  $render  the driver adapter's reply to the final answer
     */
    public function reply(
        HookInput $input,
        DriverCapability $capabilities,
        StackOperationDeadline $deadline,
        Closure $render,
        NativeHookObservation|null $observation = null,
    ): DriverReply {
        $this->assertSupportedHook($input, $capabilities);

        $identity = $this->access->hookIdentity();

        if ($deadline->hasRunOut()) {
            throw HookDeadlineExpired::forCall($identity->hookId);
        }

        $this->incomingWork->acceptAll();
        $target = $this->access->target();
        $call = new HookCallStage($input, $capabilities, $render, $identity, $target, $observation);

        return $this->transaction->runAdmittedForTarget(
            $target,
            $deadline,
            fn () => $this->evaluatedReply($target, $call),
        );
    }

    private function evaluatedReply(StackTarget $target, HookCallStage $call): DriverReply
    {
        return $this->eventActivity->evaluate(
            $target,
            fn () => $this->pipelines->run(ReplyHookPipeline::class, $call, DriverReply::class),
        );
    }

    private function assertSupportedHook(HookInput $input, DriverCapability $capabilities): void
    {
        if (! $this->isNativeHookObservation($input)) {
            $method = $input->methodName();
            $capabilities->assertSupports($method);
        }
    }

    /** @phpstan-assert-if-true NativeHookObservation $input */
    private function isNativeHookObservation(HookInput $input): bool
    {
        return $input instanceof NativeHookObservation;
    }
}
