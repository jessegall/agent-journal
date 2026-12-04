<?php

declare(strict_types=1);

namespace App\Scripts;

use App\Agents\Contracts\HookInput;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandAdmission;
use App\Drivers\Hooks\NativeHookObservation;
use App\Profiles\Data\ProfileKey;
use App\Scripts\Contracts\ProfileScripts;
use App\Scripts\Data\CompiledScript;
use App\Scripts\Data\DispatchOperand;
use App\Sessions\Contracts\SessionPolicyReader;
use App\States\Contracts\Events\Event;
use App\Support\Reflection\Contracts\ReflectorFactory;
use Generator;

final readonly class ScriptMomentExecution
{
    public const int DISPATCH_LIMIT = 10;

    public function __construct(
        private ProfileScripts $scripts,
        private SessionPolicyReader $policies,
        private ScriptCatalogue $catalogue,
        private ScriptDispatch $dispatch,
        private CommandAdmission $admission,
        private ReflectorFactory $reflectors,
    ) {}

    public function compiledFor(string $sessionId): CompiledScript
    {
        if (! $this->policies->isFrozenFor($sessionId)) {
            return CompiledScript::none();
        }

        $policy = $this->policies->policyFor($sessionId);

        if ($policy->profileKey === null || $policy->profileRevision === null) {
            return CompiledScript::none();
        }

        return $this->scripts->scriptAt(ProfileKey::fromString($policy->profileKey), $policy->profileRevision)->compiled;
    }

    /** @return Generator<int, Command<mixed>> */
    public function forEvent(string $sessionId, Event $event): Generator
    {
        $class = ScriptCatalogue::nameOf($event::class);

        if (! isset($this->catalogue->events()[$class])) {
            return;
        }

        $script = $this->compiledFor($sessionId);
        $trigger = $this->eventTrigger($script, $event);
        if ($trigger !== null) {
            yield from $this->admittedDispatches($script, $trigger, $event);
        }
    }

    public function eventTrigger(CompiledScript $script, Event $event): string|null
    {
        $class = ScriptCatalogue::nameOf($event::class);
        $trigger = 'EVENT '.$class;

        if (isset($script->handlers[$trigger])) {
            return $trigger;
        }

        foreach ($this->catalogue->eventGroups() as $name => $group) {
            if (isset($script->handlers['EVENT '.$name]) && $this->reflectors->make($group)->isInstance($event)) {
                return 'EVENT '.$name;
            }
        }

        return null;
    }

    /** @return Generator<int, Command<mixed>> */
    public function forHook(string $sessionId, HookInput $input, NativeHookObservation|null $observation): Generator
    {
        $script = $this->compiledFor($sessionId);
        $input = $this->hookInput($script, $input, $observation);

        yield from $this->admittedDispatches($script, substr($input->methodName(), 2), $input);
    }

    public function hookInput(
        CompiledScript $script,
        HookInput $input,
        NativeHookObservation|null $observation,
    ): HookInput {
        if (isset($script->handlers[substr($input->methodName(), 2)])) {
            return $input;
        }

        return $observation ?? $input;
    }

    /** @return Generator<int, Command<mixed>> */
    private function admittedDispatches(CompiledScript $script, string $trigger, object $input): Generator
    {
        foreach ($this->dispatches($script, $trigger, $input) as $command) {
            if ($this->admission->admits($command::class)->isAllowed) {
                yield $command;
            }
        }
    }

    /** @return Generator<int, Command<mixed>> */
    public function dispatches(CompiledScript $script, string $trigger, object $input): Generator
    {
        $declared = $this->inputClass($trigger);

        if ($declared === null || ! $this->reflectors->make($declared)->isInstance($input)) {
            return;
        }

        $handler = $script->handlers[$trigger] ?? null;

        if ($handler === null) {
            return;
        }

        $next = $handler->entry;
        $commands = $this->catalogue->commands();

        for ($count = 0; $count < self::DISPATCH_LIMIT; $count++) {
            $instruction = $script->instructions[$next] ?? null;

            if ($instruction === null || ! $instruction->operand instanceof DispatchOperand) {
                return;
            }

            if (isset($commands[$instruction->operand->command])) {
                yield $this->dispatch->command($instruction->operand, $input, $instruction->source);
            }

            $next = $instruction->successors['passed'];
        }
    }
    /** @return class-string|null */
    private function inputClass(string $trigger): string|null
    {
        if (str_starts_with($trigger, 'EVENT ')) {
            $name = substr($trigger, 6);

            return $this->catalogue->eventTriggers()[$name] ?? null;
        }

        return $this->catalogue->hooks()[$trigger] ?? null;
    }

}
