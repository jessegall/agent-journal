<?php

declare(strict_types=1);

namespace App\Drivers\ScriptTest;

use App\Access\Data\AccessPolicy;
use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\HookInput;
use App\Agents\Data\AgentText;
use App\Agents\Inputs\StopRequested;
use App\Drivers\Contracts\DriverAdapterRegistry;
use App\Drivers\Hooks\DriverReply;
use App\Drivers\Hooks\Dtos\HookPayload;
use App\Drivers\Hooks\GuardedFiles;
use App\Profiles\Data\ProfileAuthorization;
use App\Scripts\Data\CompiledScript;
use App\Scripts\Data\ScriptScenarioStep;
use App\Scripts\Data\ScriptTestAnswer;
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

final readonly class ScriptTestDriver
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

    public function answerStep(ScriptTestRun $run, int $index): ScriptTestAnswer
    {
        return $this->answer(
            $run->scenario->protocol,
            $run->scenario->steps[$index],
            $run->compiled,
            $run->authorization,
            $run->access,
            new StackTarget($run->id, $run->id),
            $index + 1,
        );
    }

    private function answer(
        string $protocol,
        ScriptScenarioStep $step,
        CompiledScript $compiled,
        ProfileAuthorization $authorization,
        AccessPolicy $access,
        StackTarget $target,
        int $ordinal,
    ): ScriptTestAnswer {
        $stopped = false;
        $hasMissingResponse = false;

        if (str_starts_with($step->trigger, 'EVENT ')) {
            $event = $this->events->event($step);
            $trigger = $this->moments->eventTrigger($compiled, $event) ?? $step->trigger;
            [$effects, $refused] = $this->rehearsal->effects($compiled, $trigger, $event, $authorization);
            $reply = DriverReply::emptyObject();
        } else {
            $adapter = $this->adapters->for($protocol)->withFileGuard(new GuardedFiles($this->files, $this->texts));
            $payload = HookPayload::from($step->payload);
            $identity = new HookIdentity($target->agentId, $target->sessionId, (string) $ordinal, '');
            $call = $adapter->callFor($payload, $identity);
            $trigger = $step->trigger;
            $effects = [];
            $refused = [];

            $reply = $call->replyWith(function (HookInput $input, Closure $render) use (
                $compiled, $target, $authorization, $access, $step,
                &$effects, &$refused, &$trigger, &$stopped, &$hasMissingResponse,
            ): DriverReply {
                $trigger = substr($input->methodName(), 2);
                [$effects, $refused] = $this->rehearsal->effects($compiled, $trigger, $input, $authorization);
                $stack = new AgentStack([], $this->frames, $target);
                $decision = Decision::allow();

                if ($input instanceof StopRequested && isset($compiled->handlers['STOP'])) {
                    $trigger = 'STOP';
                    $execution = new RecordedScriptExecution($step, $access);
                    $result = $this->stops->prepare($compiled, $execution);
                    $effects = [...$effects, ...$execution->commands];
                    $refused = [...$refused, ...$execution->refused];
                    $stopped = $result->port !== 'passed';
                    $hasMissingResponse = $result->status->isUnresolved();

                    if ($stopped) {
                        $reason = AgentText::of('core.scripts.rehearsal_stop', ['reason' => (string) $result->evidence]);
                        $decision = Decision::deny($reason);
                    }
                }

                $answer = new HookReply($decision, [], [], $stack);

                return $render($answer, $this->texts);
            });
        }

        return new ScriptTestAnswer(
            $ordinal, $trigger, $effects, $refused, $reply->stdout, $reply->stderr, $reply->exitCode,
            ! $hasMissingResponse && $stopped === $step->expectedRefusal && $refused === []
                && $effects === $step->expectedCommands && $reply->exitCode === $step->expectedExit,
            $compiled->handlers[$trigger]->source->line ?? null,
        );
    }
}
