<?php

declare(strict_types=1);

namespace Domain\Scripts\States;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\HookCall;
use App\Engine\Scripting\Contracts\ScriptRecipient;
use App\Engine\Scripting\RegisteredScope;
use App\Engine\Scripting\ScriptDelivery;
use App\Engine\Scripting\ScriptRegistry;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\AnyEventReceiver;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Actors\Models\Actor;
use Domain\Scripts\Dtos\ActorPayload;
use Domain\Scripts\Jobs\RunScriptDispatch;
use Domain\Scripts\Language\Grammar\Nodes\HandlerNode;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ParsedScript;
use Domain\Scripts\Language\ScriptRunner;
use Domain\Scripts\Language\ScriptValidator;
use Domain\Scripts\Models\Script;
use Override;
use PhpOption\Option;

/**
 * The root state of every agent: it runs every saved script's handlers for the agent's hooks and the journal's
 * events.
 */
#[State(Actor::class, 'scripts.root', isRoot: true)]
final class ScriptsRootState extends ActorState implements AnyEventReceiver
{
    /**
     * The texts a script sent at a stop this turn, each sent once.
     *
     * @var list<string>
     */
    public array $sentAtStop = [];

    public function __construct(
        private readonly ScriptRunner $runner,
        private readonly ActorResolver $actors,
        private readonly ScriptRegistry $registry,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Runs the scripts that handle the hook when a session starts.
     *
     * @param  HookCall  $call
     * @return iterable<mixed>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): iterable
    {
        return $this->runHook(HookType::SessionStarted, $call);
    }

    /**
     * Runs the scripts that handle the hook when a prompt is submitted.
     *
     * @param  HookCall  $call
     * @return iterable<mixed>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): iterable
    {
        $this->sentAtStop = [];

        return $this->runHook(HookType::PromptSubmitted, $call);
    }

    /**
     * Runs the scripts that handle the hook when a tool is requested.
     *
     * @param  HookCall  $call
     * @return iterable<mixed>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): iterable
    {
        return $this->runHook(HookType::ToolRequested, $call);
    }

    /**
     * Runs the scripts that handle the hook when a tool finishes.
     *
     * @param  HookCall  $call
     * @return iterable<mixed>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): iterable
    {
        return $this->runHook(HookType::ToolFinished, $call);
    }

    /**
     * Runs the scripts that handle the hook when a stop is requested.
     *
     * @param  HookCall  $call
     * @return iterable<mixed>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): iterable
    {
        foreach ($this->runHook(HookType::StopRequested, $call) as $given) {
            yield from $this->atStop($given);
        }
    }

    /**
     * Runs the scripts that handle the hook when a session ends.
     *
     * @param  HookCall  $call
     * @return iterable<mixed>
     */
    #[Hook(HookType::SessionEnded)]
    public function onSessionEnded(HookCall $call): iterable
    {
        $occurrenceKey = HookType::SessionEnded->value.':'.hash('sha256', serialize($call));

        return $this->runScripts(HookType::SessionEnded, $call, ScriptDelivery::later($occurrenceKey));
    }

    // ----------[ Events ]----------

    /**
     * Runs the scripts that handle the event.
     *
     * @param  BusMessage  $event
     * @return iterable<mixed>
     */
    #[Override]
    public function onEvent(BusMessage $event): iterable
    {
        $occurrenceKey = $event::class.':'.hash('sha256', serialize($event));

        return $this->runScripts($event::class, $event, ScriptDelivery::later($occurrenceKey));
    }

    // ----------[ Internals ]----------

    /**
     * What a script gives at a stop: a line the agent reads refuses the stop, so the agent goes on and reads it, once a
     * turn for each text; everything else as it is.
     *
     * @param  mixed  $given
     * @return iterable<mixed>
     */
    private function atStop(mixed $given): iterable
    {
        if (! $given instanceof ContextLine) {
            yield $given;

            return;
        }

        if (in_array($given->text, $this->sentAtStop, true)) {
            return;
        }

        $this->sentAtStop[] = $given->text;

        yield StateResponse::refuseStop($given->text);
    }

    /**
     * Runs the scripts that wait for the type of hook.
     *
     * @param  HookType  $hookType
     * @param  HookCall  $call
     * @return iterable<mixed>
     */
    private function runHook(HookType $hookType, HookCall $call): iterable
    {
        return $this->runScripts($hookType, $call, ScriptDelivery::inReply());
    }

    /**
     * Runs every saved script that waits for the source, for this actor when it is in the handler's scope; a script that
     * does not wait for it reads nothing, and one with a mistake, such as one written in the old language, does not run.
     *
     * @param  string|HookType  $source
     * @param  object  $occurrence
     * @param  ScriptDelivery  $delivery
     * @return iterable<mixed>
     */
    private function runScripts(string|HookType $source, object $occurrence, ScriptDelivery $delivery): iterable
    {
        foreach (Script::query()->newestFirst()->get()->values()->all() as $script) {
            $parsed = ScriptParser::parse($script->source);
            $handlers = $parsed->handlersOf($source);
            $isRunnable = $handlers !== [] && ScriptValidator::problemsOf($parsed) === [];

            if ($isRunnable) {
                yield from $this->runForActor($script, $parsed, $handlers, $occurrence, $delivery);
            }
        }
    }

    /**
     * Runs the handlers whose scope holds this actor, with the values their trigger gives it.
     *
     * @param  Script  $script
     * @param  ParsedScript  $parsed
     * @param  list<HandlerNode>  $handlers
     * @param  object  $occurrence
     * @param  ScriptDelivery  $delivery
     * @return iterable<mixed>
     */
    private function runForActor(
        Script $script,
        ParsedScript $parsed,
        array $handlers,
        object $occurrence,
        ScriptDelivery $delivery,
    ): iterable {
        $actor = $this->actors->actorOf($this->actorId);
        $type = $this->typeOf($actor);
        $chosen = array_values(array_filter($handlers, fn (HandlerNode $handler): bool => $this->runsFor($parsed, $handler, $actor, $script, $type)));

        foreach ($type as $scope) {
            foreach (array_slice($chosen, 0, 1) as $first) {
                $trigger = $first->trigger->get();

                $payload = ActorPayload::from([
                    'id' => $actor->getKey(),
                    'name' => $actor->name(),
                    'type' => $scope->name(),
                ]);

                $recipient = $this->registry->recipientOf($scope->key());

                foreach ($trigger->trigger->valuesFor($occurrence, $actor) as $values) {
                    $objects = [
                        $trigger->valuesName() => $values,
                        'actor' => $payload,
                    ];

                    $given = $this->runner->run($chosen, $parsed->names, $objects, $recipient, $delivery);

                    yield from $this->toleratedCommands($given);
                }
            }
        }
    }

    /**
     * Whether the handler runs for the actor: its scope holds the actor, and its trigger happens for the actor's type.
     *
     * @param  ParsedScript  $parsed
     * @param  HandlerNode  $handler
     * @param  Contracts\Actor  $actor
     * @param  Script  $script
     * @param  Option<RegisteredScope>  $type
     * @return bool
     */
    private function runsFor(ParsedScript $parsed, HandlerNode $handler, Contracts\Actor $actor, Script $script, Option $type): bool
    {
        $isInScope = $parsed->scopeOf($handler)->filter(static fn (RegisteredScope $scope): bool => $scope->scope->includes($actor, $script->actor_id))->isDefined();
        $typeKey = $type->map(static fn (RegisteredScope $scope): string => $scope->key())->getOrElse('');
        $recipients = $handler->trigger->get()->trigger->recipients();

        return $isInScope && in_array($typeKey, $recipients, true);
    }

    /**
     * What a script gives, each command it runs handed to a job, so a command the journal refuses never breaks the hook
     * or the event the script ran on.
     *
     * @param  iterable<mixed>  $given
     * @return iterable<mixed>
     */
    private function toleratedCommands(iterable $given): iterable
    {
        foreach ($given as $line => $value) {
            yield $line => self::toleratedOf($value);
        }
    }

    /**
     * A command a script gives, handed to a job that tolerates its refusal; anything else as it is.
     */
    private static function toleratedOf(mixed $value): mixed
    {
        if (! $value instanceof Command) {
            return $value;
        }

        return new RunScriptDispatch($value);
    }

    /**
     * The scope that names the actor's type, such as Journal.Actors.Scope.Agent; none for an actor of no type a script
     * runs for.
     *
     * @param  Contracts\Actor  $actor
     * @return Option<RegisteredScope>
     */
    private function typeOf(Contracts\Actor $actor): Option
    {
        $recipient = array_find($this->registry->recipients(), static fn (ScriptRecipient $found): bool => $found->includes($actor));
        $key = Option::fromValue($recipient)->map(static fn (ScriptRecipient $found): string => $found::key());

        return $key->flatMap($this->scopeOfKey(...));
    }

    /**
     * The scope of the key; none when no domain adds it.
     *
     * @param  string  $key
     * @return Option<RegisteredScope>
     */
    private function scopeOfKey(string $key): Option
    {
        $scope = array_find($this->registry->scopes(), static fn (RegisteredScope $found): bool => $found->key() === $key);

        return Option::fromValue($scope);
    }
}
