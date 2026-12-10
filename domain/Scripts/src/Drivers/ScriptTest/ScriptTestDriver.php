<?php

declare(strict_types=1);

namespace Domain\Scripts\Drivers\ScriptTest;

use App\Agents\Contracts\HookInput;
use App\Agents\Dtos\AgentText;
use App\Agents\Inputs\StopRequested;
use App\Agents\SignedCall;
use App\Deprecated\Access\Data\AccessPolicy;
use App\Deprecated\Access\Data\SessionAuthorization;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Drivers\Contracts\DriverAdapterRegistry;
use App\Deprecated\Drivers\Hooks\Contracts\HookResponder;
use App\Deprecated\Drivers\Hooks\DriverReply;
use App\Deprecated\Drivers\Hooks\Dtos\HookPayload;
use App\Deprecated\Drivers\Hooks\GuardedFileValidator;
use App\Deprecated\Drivers\Hooks\NativeHookObservation;
use App\Deprecated\States\AgentStack;
use App\Deprecated\States\Contracts\FrameFactory;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\HookReply;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use Closure;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptScenarioStep;
use Domain\Scripts\Data\ScriptTestReceipt;
use Domain\Scripts\Data\ScriptTestResult;
use Domain\Scripts\Dtos\ScriptTestStepInput;
use Domain\Scripts\Support\Rehearsal\RecordedScriptExecution;
use Domain\Scripts\Support\Rehearsal\ScriptEventFactory;
use Domain\Scripts\Support\Rehearsal\ScriptRehearsal;
use Domain\Scripts\Support\Rehearsal\ScriptStopRehearsal;
use Domain\Scripts\Support\Rehearsal\ScriptTrace;
use Domain\Scripts\Support\ScriptMomentExecution;

/**
 * @deprecated
 */
final readonly class ScriptTestDriver implements HookResponder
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

    public function runStep(ScriptTestStepInput $input): ScriptTestResult
    {
        return $this->evaluate(
            $input->protocol,
            $input->step,
            $input->compiled,
            $input->authorization,
            $input->access,
            $input->target,
            $input->ordinal,
        );
    }

    private function evaluate(
        string $protocol,
        ScriptScenarioStep $step,
        CompiledScript $compiled,
        SessionAuthorization $authorization,
        AccessPolicy $access,
        StackTarget $target,
        int $ordinal,
    ): ScriptTestResult {
        $stopped = false;
        $hasMissingResponse = false;
        $trace = new ScriptTrace();

        if ($this->hasEventTrigger($step)) {
            $event = $this->events->event($step);
            $trigger = $this->moments->eventTrigger($compiled, $event) ?? $step->trigger;

            $rehearsal = $this->rehearsal->effects(
                $compiled,
                $trigger,
                $event,
                $authorization,
                $step,
                $trace,
            );

            $effects = $rehearsal->commands;
            $refused = $rehearsal->refused;
            $receipts = $rehearsal->receipts;
            $reply = DriverReply::emptyObject();

            if ($rehearsal->guidance !== null) {
                $reply = DriverReply::withOutput($rehearsal->guidance);
            }
        } else {
            $guard = new GuardedFileValidator($this->files, $this->texts);
            $adapter = $this->adapters->for($protocol)->withFileGuard($guard);
            $fields = $step->payloadFields();
            $payload = HookPayload::from($fields);
            $body = json_encode($fields, JSON_THROW_ON_ERROR);
            $digest = SignedCall::digestOf($body);
            $identity = new HookIdentity($target->agentId, $target->sessionId, (string) $ordinal, $digest);
            $observation = NativeHookObservation::fromPayload($protocol, $identity, $payload);
            $call = $adapter->callFor($payload, $identity);
            $trigger = $step->trigger;
            $effects = [];
            $refused = [];
            $receipts = [];

            $reply = $call->replyWith(function (HookInput $input, Closure $render) use (
                $compiled,
                $target,
                $authorization,
                $access,
                $step,
                $observation,
                $trace,
                &$effects,
                &$refused,
                &$receipts,
                &$trigger,
                &$stopped,
                &$hasMissingResponse,
            ): DriverReply {
                $scriptInput = $this->moments->hookInput($compiled, $input, $observation);
                $trigger = substr($scriptInput->methodName(), 2);

                $rehearsal = $this->rehearsal->effects(
                    $compiled,
                    $trigger,
                    $scriptInput,
                    $authorization,
                    $step,
                    $trace,
                );

                $effects = $rehearsal->commands;
                $refused = $rehearsal->refused;
                $receipts = $rehearsal->receipts;
                $context = [];

                if ($rehearsal->guidance !== null) {
                    $context[] = $rehearsal->guidance;
                }

                $stack = new AgentStack([], $this->frames, $target);
                $decision = StateReplyDecision::allow();

                if ($this->handlesStopRequest($input, $compiled)) {
                    $trigger = 'STOP';
                    $execution = new RecordedScriptExecution($step, $access);
                    $result = $this->stops->prepare($compiled, $execution, $trace);

                    $effects = [
                        ...$effects,
                        ...$execution->commands,
                    ];

                    $refused = [
                        ...$refused,
                        ...$execution->refused,
                    ];

                    $receipts = [
                        ...$receipts,
                        ...$execution->receipts,
                    ];

                    $stopped = $result->port !== 'passed';
                    $hasMissingResponse = $result->status->isUnresolved();

                    if ($stopped) {
                        $reason = AgentText::of('scripts.rehearsal_stop', ['reason' => (string) $result->evidence]);
                        $decision = StateReplyDecision::deny($reason);
                    }
                }

                $result = new HookReply($decision, $context, [], $stack);

                return $render($result, $this->texts);
            });

            if (! $call->walksStack()) {
                $trigger = NativeHookObservation::TRIGGER;

                $rehearsal = $this->rehearsal->effects(
                    $compiled,
                    $trigger,
                    $observation,
                    $authorization,
                    $step,
                    $trace,
                );

                $effects = $rehearsal->commands;
                $refused = $rehearsal->refused;
                $receipts = $rehearsal->receipts;
            }
        }

        $unanswered = array_any(
            $receipts,
            fn (ScriptTestReceipt $receipt) => $receipt->isAdmitted && $receipt->response === null,
        );

        $matches = ! $hasMissingResponse && $refused === [];

        if ($this->expectsOutcome($step)) {
            $matches = $matches && ! $unanswered && $stopped === $step->expectsRefusal
                && $effects === $step->expectedCommands && $reply->exitCode === $step->expectedExit;
        }

        return new ScriptTestResult(
            $ordinal,
            $trigger,
            $effects,
            $refused,
            $reply->stdout,
            $reply->stderr,
            $reply->exitCode,
            $matches,
            $compiled->handlers[$trigger]->source->line ?? null,
            $receipts,
            $trace->steps,
        );
    }

    private function hasEventTrigger(ScriptScenarioStep $step): bool
    {
        return str_starts_with($step->trigger, 'EVENT ');
    }

    /** @phpstan-assert-if-true =\App\Agents\Inputs\StopRequested $input */
    private function handlesStopRequest(
        HookInput $input,
        CompiledScript $compiled,
    ): bool {
        return $input instanceof StopRequested && $compiled->handles('STOP');
    }

    private function expectsOutcome(ScriptScenarioStep $step): bool
    {
        return (bool) ($step->expectsOutcome);
    }
}
