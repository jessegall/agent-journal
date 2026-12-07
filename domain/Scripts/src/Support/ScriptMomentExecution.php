<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Agents\Contracts\HookInput;
use App\Agents\Dtos\AgentText;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandAdmission;
use App\Domains\ScriptCatalogue;
use App\Drivers\Hooks\NativeHookObservation;
use App\States\Contracts\Events\Event;
use App\States\Contracts\ScriptMomentRunner;
use App\States\Engine\Dtos\StepOutcome;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Reflection\Reflector;
use Domain\Scripts\Contracts\SessionScriptReader;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\Instruction;
use Domain\Scripts\Data\ScriptHandler;
use Domain\Scripts\Enums\ScriptOperandType;
use Domain\Scripts\Support\Rehearsal\ScriptTrace;
use Generator;

final readonly class ScriptMomentExecution implements ScriptMomentRunner
{
    public const int DISPATCH_LIMIT = 10;

    public function __construct(
        private SessionScriptReader $scripts,
        private ScriptCatalogue $catalogue,
        private ScriptDispatch $dispatch,
        private CommandAdmission $admission,
        private ReflectorFactory $reflectors,
    ) {}

    public function hasHandler(string $sessionId, string $trigger): bool
    {
        return $this->scripts->compiledFor($sessionId)->handles($trigger);
    }

    public function hasMomentHandler(string $sessionId): bool
    {
        $compiled = $this->scripts->compiledFor($sessionId);
        $triggers = array_keys($compiled->handlers);

        return array_diff($triggers, ['STOP']) !== [];
    }

    /**
     * @return Generator<int, Command<mixed>, mixed, string|null>
     */
    public function forEvent(string $sessionId, Event $event): Generator
    {
        $script = $this->scripts->compiledFor($sessionId);
        $trigger = $this->eventTrigger($script, $event);

        if ($trigger === null) {
            return null;
        }

        return yield from $this->admittedDispatches($script, $trigger, $event);
    }

    public function eventTrigger(CompiledScript $script, Event $event): string|null
    {
        if (! $this->catalogue->acceptsEvent($event)) {
            return null;
        }

        $class = ScriptCatalogue::nameOf($event::class);
        $trigger = 'EVENT '.$class;

        if ($script->handles($trigger)) {
            return $trigger;
        }

        return $this->groupTrigger($script, $event);
    }

    /**
     * @return Generator<int, Command<mixed>, mixed, AgentText|null> the guidance the script gives, if any
     */
    public function forHook(string $sessionId, HookInput $input, NativeHookObservation|null $observation = null): Generator
    {
        $script = $this->scripts->compiledFor($sessionId);
        $input = $this->hookInput($script, $input, $observation);

        $trigger = substr($input->methodName(), 2);

        $guidance = yield from $this->admittedDispatches($script, $trigger, $input);

        if ($guidance === null) {
            return null;
        }

        return AgentText::of('scripts.guidance', ['text' => $guidance]);
    }

    public function hookInput(
        CompiledScript $script,
        HookInput $input,
        NativeHookObservation|null $observation = null,
    ): HookInput {
        $trigger = substr($input->methodName(), 2);

        if ($script->handles($trigger)) {
            return $input;
        }

        return $observation ?? $input;
    }

    /**
     * @return Generator<int, Command<mixed>, mixed, string|null>
     */
    private function admittedDispatches(CompiledScript $script, string $trigger, object $input): Generator
    {
        $effects = $this->dispatches($script, $trigger, $input);

        foreach ($effects as $command) {
            if ($this->isCommandAdmitted($command)) {
                yield $command;
            }
        }

        return $effects->getReturn();
    }

    /**
     * @return Generator<int, Command<mixed>, mixed, string|null>
     */
    public function dispatches(
        CompiledScript $script,
        string $trigger,
        object $input,
        ScriptTrace|null $trace = null,
    ): Generator {
        $declared = $this->acceptedInputClass($trigger, $input);

        if ($declared === null) {
            return null;
        }

        $handler = $script->handlers[$trigger] ?? null;

        if ($handler === null) {
            return null;
        }

        return yield from $this->followDispatches($script, $handler, $trigger, $input, $declared, $trace);
    }

    private function condition(Instruction $instruction, TriggerFieldReader $reader): StepOutcome
    {
        $condition = $instruction->condition();

        if ($this->hasPassedSuccessor($instruction)) {
            return $condition->check($reader->read(...));
        }

        return $condition->branch($reader->read(...));
    }

    /**
     * @return class-string|null
     */
    private function inputClass(string $trigger): string|null
    {
        if ($this->isEventTrigger($trigger)) {
            $name = substr($trigger, 6);

            return $this->catalogue->eventTriggers()[$name] ?? null;
        }

        return $this->catalogue->hooks()[$trigger] ?? null;
    }

    /**
     * @param  class-string  $declared
     * @return Generator<int, Command<mixed>, mixed, string|null>
     */
    private function followDispatches(
        CompiledScript $script,
        ScriptHandler $handler,
        string $trigger,
        object $input,
        string $declared,
        ScriptTrace|null $trace = null,
    ): Generator {
        $next = $handler->entry;
        $trace?->start($trigger, $next);
        $commands = $this->catalogue->commands();
        $fields = $this->catalogue->fieldTypes($declared);
        $reader = new TriggerFieldReader($input, $fields);
        $dispatches = 0;

        for ($count = 0; $count < ScriptCursor::STATEMENT_LIMIT; $count++) {
            $instruction = $script->instructions[$next] ?? null;

            if ($instruction === null) {
                return null;
            }

            switch ($instruction->operand->type) {
                case ScriptOperandType::Condition:
                case ScriptOperandType::Logic:
                    $outcome = $this->condition($instruction, $reader);
                    $port = $outcome->port ?? 'failure';
                    $trace?->take($next, $instruction, $port);
                    $next = $instruction->successors[$port];

                    break;
                case ScriptOperandType::Text:
                    $text = $instruction->text();
                    $trace?->guidance($next, $instruction, $text);

                    return $text;
                case ScriptOperandType::Dispatch:
                    if ($dispatches >= self::DISPATCH_LIMIT) {
                        return null;
                    }

                    $operand = $instruction->dispatchCall();

                    $hasDispatchCommand = isset($commands[$operand->command]);

                    if ($hasDispatchCommand) {
                        $command = $this->dispatch->command($operand, $input, $instruction->source);
                        $trace?->dispatch($next, $instruction, $command);

                        yield $command;
                    } else {
                        $trace?->take($next, $instruction, 'passed');
                    }

                    $dispatches++;
                    $next = $instruction->successors['passed'];

                    break;
                case ScriptOperandType::Command:
                    return null;
            }
        }

        return null;
    }

    /** @return class-string|null */
    private function acceptedInputClass(string $trigger, object $input): string|null
    {
        if ($this->hasUnacceptedEvent($input)) {
            return null;
        }

        $declared = $this->inputClass($trigger);

        if ($this->isUndeclaredInput($declared, $input)) {
            return null;
        }

        return $declared;
    }

    private function groupTrigger(CompiledScript $script, Event $event): string|null
    {
        foreach ($this->catalogue->eventGroups() as $name => $group) {
            $trigger = 'EVENT '.$name;

            if ($this->handlesEventGroup($script, $trigger, $event, $group)) {
                return $trigger;
            }
        }

        return null;
    }

    /** @param class-string $group */
    private function handlesEventGroup(CompiledScript $script, string $trigger, Event $event, string $group): bool
    {
        return $script->handles($trigger) && Reflector::matchesType($event::class, $group);
    }

    private function isEventTrigger(string $trigger): bool
    {
        return str_starts_with($trigger, 'EVENT ');
    }

    private function hasPassedSuccessor(Instruction $instruction): bool
    {
        return isset($instruction->successors['passed']);
    }

    /** @param  Command<mixed>  $command */
    private function isCommandAdmitted(Command $command): bool
    {
        return (bool) ($this->admission->admits($command::class)->isAllowed);
    }

    /** @phpstan-assert-if-true =\App\States\Contracts\Events\Event $input */
    private function hasUnacceptedEvent(object $input): bool
    {
        return $input instanceof Event && ! $this->catalogue->acceptsEvent($input);
    }

    /**
     * @param  class-string|null  $declared
     *
     * @phpstan-assert-if-false !=null $declared
     */
    private function isUndeclaredInput(string|null $declared, object $input): bool
    {
        return $declared === null || ! $this->reflectors->make($declared)->isInstance($input);
    }
}
