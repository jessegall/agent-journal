<?php

declare(strict_types=1);

namespace Domain\Scripts\Drivers\ScriptTest;

use App\Access\Data\AccessPolicy;
use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Agents\Dtos\AgentText;
use App\Agents\Inputs\StopRequested;
use App\Agents\SignedCall;
use App\Drivers\Contracts\DriverAdapterRegistry;
use App\Drivers\Hooks\Contracts\HookResponder;
use App\Drivers\Hooks\DriverReply;
use App\Drivers\Hooks\Dtos\HookPayload;
use App\Drivers\Hooks\GuardedFileCheck;
use App\Drivers\Hooks\NativeHookObservation;
use App\Bus\Contracts\Command;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptScenarioStep;
use Domain\Scripts\Data\ScriptTestReceipt;
use Domain\Scripts\Data\ScriptTestResult;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Rehearsal\RecordedScriptExecution;
use Domain\Scripts\Rehearsal\ScriptEventFactory;
use Domain\Scripts\Rehearsal\ScriptRehearsal;
use Domain\Scripts\Rehearsal\ScriptStopRehearsal;
use Domain\Scripts\Rehearsal\ScriptTrace;
use Domain\Scripts\Support\ScriptMomentExecution;
use App\States\AgentStack;
use App\States\Contracts\FrameFactory;
use App\States\Data\StackTarget;
use App\States\Decisions\StateReplyDecision;
use App\States\HookReply;
use App\Support\Inputs\Data\HookIdentity;
use Closure;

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

    public function runStep(ScriptTestRun $run, int $index): ScriptTestResult
    {
        return $this->evaluate(
            $run->scenario->protocol,
            $run->scenario->steps[$index],
            $run->compiled,
            $run->admitted_commands,
            $run->access,
            $run->frame->target(),
            $index + 1,
        );
    }

    /** @param list<class-string<Command<mixed>>> $admittedCommands */
    private function evaluate(
        string $protocol,
        ScriptScenarioStep $step,
        CompiledScript $compiled,
        array $admittedCommands,
        AccessPolicy $access,
        StackTarget $target,
        int $ordinal,
    ): ScriptTestResult {
        $stopped = false;
        $hasMissingResponse = false;
        $trace = new ScriptTrace();

        if (str_starts_with($step->trigger, 'EVENT ')) {
            $event = $this->events->event($step);
            $trigger = $this->moments->eventTrigger($compiled, $event) ?? $step->trigger;

            $rehearsal = $this->rehearsal->effects(
                $compiled,
                $trigger,
                $event,
                $admittedCommands,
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
            $adapter = $this->adapters->for($protocol)->withFileGuard(new GuardedFileCheck($this->files, $this->texts));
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
                $admittedCommands,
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
                    $admittedCommands,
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

                if ($input instanceof StopRequested && $compiled->handles('STOP')) {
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
                    $admittedCommands,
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

        if ($step->expectsOutcome) {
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
}
