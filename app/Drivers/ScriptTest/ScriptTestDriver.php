<?php

declare(strict_types=1);

namespace App\Drivers\ScriptTest;

use App\Access\Data\AccessPolicy;
use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Agents\Data\AgentText;
use App\Agents\Inputs\StopRequested;
use App\Drivers\Contracts\DriverAdapterRegistry;
use App\Drivers\Hooks\Contracts\HookDecider;
use App\Drivers\Hooks\DriverReply;
use App\Drivers\Hooks\Dtos\HookPayload;
use App\Drivers\Hooks\NativeHookObservation;
use App\Drivers\Hooks\GuardedFiles;
use App\Profiles\Data\ProfileAuthorization;
use App\Scripts\Data\CompiledScript;
use App\Scripts\Data\ScriptScenarioStep;
use App\Scripts\Data\ScriptTestResult;
use App\Scripts\Data\ScriptTestReceipt;
use App\Scripts\Models\ScriptTestRun;
use App\Scripts\Rehearsal\RecordedScriptExecution;
use App\Scripts\Rehearsal\ScriptEventFactory;
use App\Scripts\Rehearsal\ScriptRehearsal;
use App\Scripts\Rehearsal\ScriptStopRehearsal;
use App\Scripts\ScriptMomentExecution;
use App\States\AgentStack;
use App\States\Contracts\FrameFactory;
use App\States\Data\StackTarget;
use App\States\Decisions\Decision;
use App\States\HookReply;
use App\Support\Inputs\Dtos\HookIdentity;
use Closure;

final readonly class ScriptTestDriver implements HookDecider
{
    public function __construct(
        private DriverAdapterRegistry $adapters,
        private ScriptEventFactory $events,
        private ScriptMomentExecution $moments,
        private ScriptRehearsal $rehearsal,
        private ScriptStopRehearsal $stops,
        private FrameFactory $frames,
        private AgentTextRenderer $texts,
        private RecordedFilePolicy $files,
    ) {}

    public function runStep(ScriptTestRun $run, int $index): ScriptTestResult
    {
        return $this->evaluate(
            $run->scenario->protocol,
            $run->scenario->steps[$index],
            $run->compiled,
            $run->authorization,
            $run->access,
            $run->frame->target(),
            $index + 1,
        );
    }

    private function evaluate(
        string $protocol,
        ScriptScenarioStep $step,
        CompiledScript $compiled,
        ProfileAuthorization $authorization,
        AccessPolicy $access,
        StackTarget $target,
        int $ordinal,
    ): ScriptTestResult {
        $stopped = false;
        $hasMissingResponse = false;

        if (str_starts_with($step->trigger, 'EVENT ')) {
            $event = $this->events->event($step);
            $trigger = $this->moments->eventTrigger($compiled, $event) ?? $step->trigger;
            [$effects, $refused, $receipts] = $this->rehearsal->effects(
                $compiled, $trigger, $event, $authorization, $step,
            );
            $reply = DriverReply::emptyObject();
        } else {
            $adapter = $this->adapters->for($protocol)->withFileGuard(new GuardedFiles($this->files, $this->texts));
            $payload = HookPayload::from($step->payloadFields());
            $identity = new HookIdentity($target->agentId, $target->sessionId, (string) $ordinal, '');
            $observation = NativeHookObservation::fromPayload($protocol, $identity, $payload);
            $call = $adapter->callFor($payload, $identity);
            $trigger = $step->trigger;
            $effects = [];
            $refused = [];
            $receipts = [];

            $reply = $call->replyWith(function (HookInput $input, Closure $render) use (
                $compiled, $target, $authorization, $access, $step, $observation,
                &$effects, &$refused, &$receipts, &$trigger, &$stopped, &$hasMissingResponse,
            ): DriverReply {
                $scriptInput = $this->moments->hookInput($compiled, $input, $observation);
                $trigger = substr($scriptInput->methodName(), 2);
                [$effects, $refused, $receipts] = $this->rehearsal->effects(
                    $compiled, $trigger, $scriptInput, $authorization, $step,
                );
                $stack = new AgentStack([], $this->frames, $target);
                $decision = Decision::allow();

                if ($input instanceof StopRequested && isset($compiled->handlers['STOP'])) {
                    $trigger = 'STOP';
                    $execution = new RecordedScriptExecution($step, $access);
                    $result = $this->stops->prepare($compiled, $execution);
                    $effects = [...$effects, ...$execution->commands];
                    $refused = [...$refused, ...$execution->refused];
                    $receipts = [...$receipts, ...$execution->receipts];
                    $stopped = $result->port !== 'passed';
                    $hasMissingResponse = $result->status->isUnresolved();

                    if ($stopped) {
                        $reason = AgentText::of('core.scripts.rehearsal_stop', ['reason' => (string) $result->evidence]);
                        $decision = Decision::deny($reason);
                    }
                }

                $result = new HookReply($decision, [], [], $stack);

                return $render($result, $this->texts);
            });

            if (! $call->walksStack()) {
                $trigger = NativeHookObservation::TRIGGER;
                [$effects, $refused, $receipts] = $this->rehearsal->effects(
                    $compiled, $trigger, $observation, $authorization, $step,
                );
            }
        }

        $unanswered = array_any(
            $receipts,
            fn (ScriptTestReceipt $receipt) => $receipt->isAdmitted && $receipt->response === null,
        );

        return new ScriptTestResult(
            $ordinal, $trigger, $effects, $refused, $reply->stdout, $reply->stderr, $reply->exitCode,
            ! $unanswered && ! $hasMissingResponse && $stopped === $step->expectsRefusal && $refused === []
                && $effects === $step->expectedCommands && $reply->exitCode === $step->expectedExit,
            $compiled->handlers[$trigger]->source->line ?? null,
            $receipts,
        );
    }
}
