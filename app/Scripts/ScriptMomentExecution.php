<?php

declare(strict_types=1);

namespace App\Scripts;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandAdmission;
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
        $trigger = 'EVENT '.$class;

        if (isset($script->handlers[$trigger])) {
            yield from $this->commands($sessionId, $trigger, $event);

            return;
        }

        foreach ($this->catalogue->eventGroups() as $name => $group) {
            if ($this->reflectors->is($event, $group) && isset($script->handlers['EVENT '.$name])) {
                yield from $this->commands($sessionId, 'EVENT '.$name, $event);

                return;
            }
        }
    }

    /** @return Generator<int, Command<mixed>> */
    public function commands(string $sessionId, string $trigger, object $input): Generator
    {
        $declared = $this->inputClass($trigger);

        if ($declared === null || ! $this->reflectors->is($input, $declared)) {
            return;
        }

        $script = $this->compiledFor($sessionId);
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
                $command = $this->dispatch->command($instruction->operand, $input, $instruction->source);

                if ($this->admission->admits($command::class)->isAllowed) {
                    yield $command;
                }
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
