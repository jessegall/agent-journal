<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Bus\Command;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\Enums\ScriptType;
use App\Engine\Scripting\RegisteredTrigger;
use Domain\Scripts\Language\Grammar\Nodes\HandlerNode;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Validates that a parsed script names only triggers, values and commands the journal has: each node hands it what it
 * names, and it gathers the problems.
 */
final class ScriptValidator implements ScriptValidation
{
    /**
     * The name a script reads the actor of a handler by.
     */
    private const string ACTOR = 'actor';

    /**
     * The name a handler that waits for an event reads its values by.
     */
    private const string EVENT_VALUES = 'event';

    /**
     * The values of the actor a handler runs for.
     */
    private const array ACTOR_VALUES = [
        'id',
        'name',
        'type',
    ];

    /**
     * @var list<ScriptSyntaxError>
     */
    private array $problems = [];

    /**
     * The name the values of the handler being validated have in it: hook or event.
     */
    private string $valuesName = '';

    /**
     * The names of the values of the handler being validated.
     *
     * @var list<string>
     */
    private array $valueNames = [];

    /**
     * The declared PHP type of each value of the handler being validated, by its name.
     *
     * @var array<string, string>
     */
    private array $valueTypes = [];

    private function __construct() {}

    /**
     * What keeps the script from running, in the order of the script; none when it can run.
     *
     * @return list<ScriptSyntaxError>
     */
    public static function problemsOf(ParsedScript $script): array
    {
        $validator = new self();

        $validator->validateScript($script);

        $problems = [
            ...$script->mistakes,
            ...new ScriptLayoutValidator($script)->problems(),
            ...$validator->problems,
        ];

        usort($problems, static fn (ScriptSyntaxError $first, ScriptSyntaxError $second): int => $first->scriptLine <=> $second->scriptLine);

        return $problems;
    }

    /**
     * Fails with the first problem unless every handler of the script can run.
     */
    public static function validate(ParsedScript $script): void
    {
        foreach (self::problemsOf($script) as $problem) {
            throw $problem;
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function field(array $path, int $line): void
    {
        $known = [
            $this->valuesName => $this->valueNames,
            self::ACTOR => self::ACTOR_VALUES,
        ];

        $valueNames = $known[$path[0]] ?? null;

        if ($valueNames === null) {
            $this->refuseForeignValues($path[0], $line);

            return;
        }

        $this->validateValueName($path, $valueNames, $line);
    }

    /**
     * Adds a problem for values the handler does not read, such as event in a hook handler.
     */
    private function refuseForeignValues(string $valuesName, int $line): void
    {
        $this->refuse($line, __('scripts.language.validator.field.refuse', [
            'path' => $valuesName,
            'values' => $this->valuesName,
        ]));
    }

    /**
     * Adds a problem unless the path names one of the values.
     *
     * @param  non-empty-list<string>  $path
     * @param  list<string>  $valueNames
     */
    private function validateValueName(array $path, array $valueNames, int $line): void
    {
        $names = array_slice($path, 1, 1);
        $isKnownValue = array_intersect($names, $valueNames) !== [];

        if (! $isKnownValue) {
            $this->refuse($line, __('scripts.language.validator.field.unknown_value', [
                'values' => $path[0],
                'name' => $path[1] ?? $path[0],
            ]));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function valueType(array $path): Option
    {
        if ($path[0] === self::ACTOR) {
            return new Some(ScriptType::Text);
        }

        $names = array_slice($path, 1, 1);
        $wanted = array_flip($names);
        $declared = array_intersect_key($this->valueTypes, $wanted);

        return Option::fromValue(array_first($declared))->flatMap(ScriptType::ofDeclared(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function command(string $class, int $line): void
    {
        if (! Reflector::isStrictSubtype($class, Command::class)) {
            $this->refuse($line, __('scripts.language.validator.command.refuse', ['class' => $class]));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refuseUnderEvent(int $line, string $words): void
    {
        $isUnderEvent = $this->valuesName === self::EVENT_VALUES;

        if ($isUnderEvent) {
            $this->refuse($line, __('scripts.language.validator.refuse_under_event', ['words' => $words]));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refuse(int $line, string $reason): void
    {
        $this->problems[] = ScriptSyntaxError::at($line, $reason);
    }

    /**
     * Adds a problem for each USE of an unknown group and each GLOBAL SCOPE after the first, and validates each handler.
     */
    private function validateScript(ParsedScript $script): void
    {
        foreach ($script->names->unknownUses() as $use) {
            $this->refuse($use->line, __('scripts.language.validator.unknown_use', ['group' => $use->group]));
        }

        foreach (array_slice($script->globalScopes(), 1) as $scope) {
            $this->refuse($scope->line, __('scripts.language.validator.second_global_scope'));
        }

        foreach ($script->handlers as $handler) {
            $this->validateHandler($handler, $script);
        }
    }

    /**
     * Adds a problem for a trigger or scope the script does not have, or a trigger that never happens in the scope, and
     * validates the statements against the values of the trigger.
     */
    private function validateHandler(HandlerNode $handler, ParsedScript $script): void
    {
        foreach ($script->scopeNameOf($handler) as $scopeName) {
            $this->validateScope($handler, $script, $scopeName);
        }

        if ($handler->trigger->isEmpty()) {
            $this->refuse($handler->line, $script->names->triggerProblemWith($handler->triggerName));

            return;
        }

        $trigger = $handler->trigger->get();

        $this->valuesName = $trigger->valuesName();
        $this->valueNames = self::valueNamesOf($trigger);
        $this->valueTypes = self::valueTypesOf($trigger);

        $handler->validate($this);
    }

    /**
     * Adds a problem for a scope the journal does not have, or one the handler's trigger never happens in.
     */
    private function validateScope(HandlerNode $handler, ParsedScript $script, string $scopeName): void
    {
        $scope = $script->names->scopeOf($scopeName);

        if ($scope->isEmpty()) {
            $this->refuse($handler->line, $script->names->scopeProblemWith($scopeName));

            return;
        }

        foreach ($handler->trigger as $trigger) {
            $sharedTypes = array_intersect($scope->get()->scope->recipients(), $trigger->trigger->recipients());

            if ($sharedTypes === []) {
                $this->refuse($handler->line, __('scripts.language.validator.trigger_outside_scope', [
                    'trigger' => $handler->triggerName,
                    'scope' => $scopeName,
                ]));
            }
        }
    }

    /**
     * The names of the values a trigger gives a script.
     *
     * @return list<string>
     */
    private static function valueNamesOf(RegisteredTrigger $trigger): array
    {
        $properties = Reflector::of($trigger->trigger->values())->properties();

        return array_map(static fn (ReflectedProperty $property): string => $property->name(), $properties);
    }

    /**
     * The declared PHP type of each value a trigger gives a script, by its name.
     *
     * @return array<string, string>
     */
    private static function valueTypesOf(RegisteredTrigger $trigger): array
    {
        $types = [];

        foreach (Reflector::of($trigger->trigger->values())->properties() as $property) {
            $types[$property->name()] = $property->namedType()->getOrElse('mixed');
        }

        return $types;
    }
}
