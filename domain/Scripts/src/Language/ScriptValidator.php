<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Actors\Attributes\ActorKey;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use Domain\Scripts\Attributes\TriggeredBy;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\ScriptValidation;
use Domain\Scripts\Enums\ScriptGrammarWord;
use Domain\Scripts\Enums\ScriptType;
use Domain\Scripts\Exceptions\ScriptValidatorBroken;
use Domain\Scripts\Language\Grammar\Nodes\ArgumentNode;
use Domain\Scripts\Language\Grammar\Nodes\HandlerNode;
use Override;

/**
 * Validates that a parsed script names only triggers, values and commands the journal has: each node hands it what it
 * names, and it gathers the problems.
 */
final class ScriptValidator implements ScriptValidation
{
    /**
     * The word that keeps a store under a name of its own.
     */
    private const string ALIAS_WORD = ScriptGrammarWord::As->value;

    /**
     * The name a script reads the actor of a handler by.
     */
    private const string ACTOR = 'actor';

    /**
     * The first part of a full name a script writes as a value, such as Journal.Tasks.Enums.Status.Open.
     */
    private const string FULL_NAME_START = 'Journal';

    /**
     * The name a handler that waits for an event reads its values by.
     */
    private const string EVENT_VALUES = 'event';

    /**
     * The values of the actor a handler runs for.
     */
    private const array ACTOR_VALUES = ['id', 'name', 'type'];

    /**
     * @var list<ScriptSyntaxError>
     */
    private array $problems = [];

    /**
     * The resolver of the names the script being validated writes, its commands among them.
     */
    private ScriptNameResolver $names;

    /**
     * The keys of the types of actor each block being validated can run for, such as Agent, the innermost last; none
     * when it runs for nobody.
     *
     * @var list<list<string>>
     */
    private array $actorTypeFrames = [[]];

    /**
     * Whether the handler being validated runs before a command, which it may refuse.
     */
    private bool $isBeforeCommand = false;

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

    /**
     * The declared PHP type of the items of each list value the trigger gives, by the value's name.
     *
     * @var array<string, string>
     */
    private array $valueItemTypes = [];

    /**
     * The names each block being validated gave, with their types when known, the innermost block last.
     *
     * @var list<array<string, Option<ScriptType>>>
     */
    private array $frames = [[]];

    /**
     * The stores of the script, with the type of their first value, by the name the script calls them.
     *
     * @var array<string, Option<ScriptType>>
     */
    private array $stores = [];

    /**
     * The words that declare each store of the script, such as ACTOR STORE, by the name the script calls it.
     *
     * @var array<string, string>
     */
    private array $storeWords = [];

    /**
     * The line that declares each store, by the name the script calls it.
     *
     * @var array<string, int>
     */
    private array $storeLines = [];

    /**
     * The name the script calls each store, by the words that declare it and the name it is kept as.
     *
     * @var array<string, string>
     */
    private array $storeNamesByKept = [];

    /**
     * @param  Option<string>  $valuesName  the name the values of the handler being validated have in it, as its AS
     *                                      gives it; none before the first handler
     */
    private function __construct(private Option $valuesName = new None()) {}

    /**
     * What keeps the script from running, in the order of the script; none when it can run.
     *
     * @param  ParsedScript  $script
     * @return list<ScriptSyntaxError>
     */
    public static function problemsOf(ParsedScript $script): array
    {
        $validator = new self();

        $validator->validateScript($script);

        $problems = [...$script->mistakes, ...new ScriptLayoutValidator($script)->problems(), ...$validator->problems];

        usort(
            $problems,
            static fn (
                ScriptSyntaxError $first,
                ScriptSyntaxError $second,
            ): int => $first->scriptLine <=> $second->scriptLine,
        );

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
        if ($path[0] === self::FULL_NAME_START) {
            $this->validateFullName($path, $line);

            return;
        }

        if ($this->isDefinedName($path[0])) {
            $this->refuseFieldsOf(array_slice($path, 0, 1), $path, $line);

            return;
        }

        $this->validateKnownValue($path, $line);
    }

    /**
     * Adds a problem when the path reads a field of the value it names: a text, a number, a yes or no and a list have
     * none.
     *
     * @param  non-empty-list<string>  $value
     * @param  non-empty-list<string>  $path
     * @param  int  $line
     */
    private function refuseFieldsOf(array $value, array $path, int $line): void
    {
        $fields = array_slice($path, count($value));

        $valueName = implode('.', $value);

        foreach (array_slice($fields, 0, 1) as $field) {
            $reason = __('scripts.language.validator.field.no_field', [
                'value' => $valueName,
                'name' => $field,
            ]);

            $this->refuse($line, $reason);
        }
    }

    /**
     * Adds a problem unless the path names a value of the trigger or of the actor.
     *
     * @param  non-empty-list<string>  $path
     * @param  int  $line
     */
    private function validateKnownValue(array $path, int $line): void
    {
        $known = [];

        foreach ($this->valuesName as $valuesName) {
            $known[$valuesName] = $this->valueNames;
        }

        $known[self::ACTOR] = self::ACTOR_VALUES;

        $valueNames = $known[$path[0]] ?? null;

        if ($valueNames === null) {
            $this->refuseForeignValues($path[0], $line);

            return;
        }

        $this->validateValueName($path, $valueNames, $line);

        $this->refuseFieldsOf(array_slice($path, 0, 2), $path, $line);
    }

    /**
     * The type of the value a full name written as a value stands for; none for a name the journal does not have.
     *
     * @param  non-empty-list<string>  $path
     * @return Option<ScriptType>
     */
    private function typeOfFullName(array $path): Option
    {
        $name = implode('.', $path);

        return $this->names->valueOfName($name)->flatMap(ScriptType::ofValue(...));
    }

    /**
     * Adds a problem unless the full name written as a value stands for a scope or a value of a fixed set.
     *
     * @param  non-empty-list<string>  $path
     * @param  int  $line
     */
    private function validateFullName(array $path, int $line): void
    {
        $name = implode('.', $path);

        if ($this->names->valueOfName($name)->isEmpty()) {
            $this->refuse($line, __('scripts.language.validator.unknown_full_name', ['name' => $name]));
        }
    }

    /**
     * Adds a problem for values the handler does not read, such as event in a hook handler.
     */
    private function refuseForeignValues(string $valuesName, int $line): void
    {
        foreach ($this->valuesName as $handlerValuesName) {
            $this->refuse($line, __('scripts.language.validator.field.refuse', [
                'path' => $valuesName,
                'values' => $handlerValuesName,
            ]));
        }
    }

    /**
     * Adds a problem unless the path names one of the values.
     *
     * @param  non-empty-list<string>  $path
     * @param  list<string>  $valueNames
     * @param  int  $line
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
        if ($path[0] === self::FULL_NAME_START) {
            return $this->typeOfFullName($path);
        }

        if ($this->isDefinedName($path[0])) {
            return $this->typeOfName($path);
        }

        if ($path[0] === self::ACTOR) {
            return new Some(ScriptType::Text);
        }

        return $this->typeOfTriggerValue($path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function itemType(array $path): Option
    {
        if (! $this->isTriggerValue($path)) {
            return None::create();
        }

        return Option::fromValue($this->valueItemTypes[$path[1]] ?? null)->flatMap(ScriptType::ofDeclared(...));
    }

    /**
     * Whether it is trigger value.
     *
     * @param  non-empty-list<string>  $path
     * @return bool
     */
    private function isTriggerValue(array $path): bool
    {
        return $this->valuesName->select($path[0])->isDefined() && count($path) === 2;
    }

    /**
     * The type the trigger declares for the value the path names; none when it declares none.
     *
     * @param  non-empty-list<string>  $path
     * @return Option<ScriptType>
     */
    private function typeOfTriggerValue(array $path): Option
    {
        $names = array_slice($path, 1, 1);
        $wanted = array_flip($names);
        $declared = array_intersect_key($this->valueTypes, $wanted);

        return Option::fromValue(array_first($declared))->flatMap(ScriptType::ofDeclared(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function command(string $name, array $valueTypes, int $line): void
    {
        $registered = $this->names->commandOf($name);

        if ($registered->isEmpty()) {
            $this->refuse($line, $this->names->commandProblemWith($name));

            return;
        }

        $parameters = self::parametersOf(WordOf::of($registered->get()->command)->values);
        $given = self::valueTypesByName($parameters, $valueTypes);

        $this->validateCommandValues($name, $parameters, $given, $line);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function page(string $name, int $line, Option $valueType = new None()): void
    {
        $registered = $this->names->pageOf($name);

        if ($registered->isEmpty()) {
            $this->refuse($line, $this->names->pageProblemWith($name));

            return;
        }

        $parameters = self::parametersOf(WordOf::of($registered->get()->page)->values);
        $given = self::singleValueTypes($parameters, $valueType);

        $this->validateCommandValues($name, $parameters, $given, $line);
    }

    /**
     * Adds a problem for each value the command or page does not take or takes of another type, and each it needs and
     * lacks.
     *
     * @param  string  $name
     * @param  array<string, ReflectedParameter>  $parameters
     * @param  array<string, Option<ScriptType>>  $given  the types of the given values, by the names the command takes
     * @param  int  $line
     */
    private function validateCommandValues(string $name, array $parameters, array $given, int $line): void
    {
        foreach ($given as $valueName => $type) {
            $this->validateCommandValue($name, $parameters, $valueName, $line, $type);
        }

        foreach ($parameters as $parameter) {
            $this->validateGivenValue($name, $parameters, $parameter, $given, $line);
        }
    }

    /**
     * The types of the given values by the names the command takes: one value without a name under its first name.
     *
     * @param  array<string, ReflectedParameter>  $parameters
     * @param  array<string, Option<ScriptType>>  $valueTypes
     * @return array<string, Option<ScriptType>>
     */
    private static function valueTypesByName(array $parameters, array $valueTypes): array
    {
        if (! array_key_exists(ArgumentNode::UNNAMED, $valueTypes)) {
            return $valueTypes;
        }

        return self::singleValueTypes($parameters, $valueTypes[ArgumentNode::UNNAMED]);
    }

    /**
     * Adds a problem for a value the command does not take, or one of a type it does not take.
     *
     * @param  string  $command
     * @param  array<string, ReflectedParameter>  $parameters
     * @param  string  $valueName
     * @param  Option<ScriptType>  $type
     * @param  int  $line
     */
    private function validateCommandValue(
        string $command,
        array $parameters,
        string $valueName,
        int $line,
        Option $type = new None(),
    ): void {
        if (! array_key_exists($valueName, $parameters)) {
            $this->refuse($line, __('scripts.language.validator.command.unknown_value', [
                'command' => $command,
                'name' => $valueName,
                'form' => self::writtenFormOf($command, $parameters),
            ]));

            return;
        }

        $declared = self::declaredTypeOf($parameters[$valueName]);

        foreach ($type as $given) {
            $isWrongType = $declared->isDefined() && $declared->get() !== $given;

            if ($isWrongType) {
                $this->refuse($line, __('scripts.language.validator.command.wrong_type', [
                    'name' => $valueName,
                    'type' => $declared->get()->label(),
                ]));
            }
        }
    }

    /**
     * Adds a problem for a value the command needs and the script does not give.
     *
     * @param  string  $command
     * @param  array<string, ReflectedParameter>  $parameters
     * @param  ReflectedParameter  $parameter
     * @param  array<string, Option<ScriptType>>  $given
     * @param  int  $line
     */
    private function validateGivenValue(
        string $command,
        array $parameters,
        ReflectedParameter $parameter,
        array $given,
        int $line,
    ): void {
        $isMissing = ! $parameter->isOptional() && ! array_key_exists($parameter->name(), $given);

        if ($isMissing) {
            $this->refuse($line, __('scripts.language.validator.command.missing_value', [
                'command' => $command,
                'name' => $parameter->name(),
                'form' => self::writtenFormOf($command, $parameters),
            ]));
        }
    }

    /**
     * The command as a script writes it, with each value it takes by its name and its type.
     *
     * @param  string  $command
     * @param  array<string, ReflectedParameter>  $parameters
     * @return string
     */
    private static function writtenFormOf(string $command, array $parameters): string
    {
        return $command.'('.implode(', ', array_map(self::writtenValueOf(...), array_values($parameters))).')';
    }

    /**
     * One value as a script writes it: its name, and its type where a script has a word for it.
     */
    private static function writtenValueOf(ReflectedParameter $parameter): string
    {
        $type = self::declaredTypeOf($parameter)->map(static fn (ScriptType $type): string => $type->label());

        return $type->map(
            static fn (string $label): string => "{$parameter->name()}: {$label}",
        )->getOrElse($parameter->name());
    }

    /**
     * The type a script gives a parameter of a values class; none for a type a script has no word for.
     *
     * @param  ReflectedParameter  $parameter
     * @return Option<ScriptType>
     */
    private static function declaredTypeOf(ReflectedParameter $parameter): Option
    {
        $named = $parameter->type()->filter(static fn (DeclaredType $type): bool => $type->isNamed());

        return $named->flatMap(static fn (DeclaredType $type): Option => ScriptType::ofDeclared($type->name()));
    }

    /**
     * The constructor parameters of a values class, by their names.
     *
     * @param  class-string  $valuesClass
     * @return array<string, ReflectedParameter>
     */
    private static function parametersOf(string $valuesClass): array
    {
        $parameters = Reflector::of($valuesClass)
            ->constructor()
            ->map(static fn ($constructor): array => $constructor->parameters())
            ->getOrElse([]);

        $names = array_map(static fn (ReflectedParameter $parameter): string => $parameter->name(), $parameters);

        return array_combine($names, $parameters);
    }

    /**
     * The type of one value without a name, under the name of the first value the command or page takes.
     *
     * @param  array<string, ReflectedParameter>  $parameters
     * @param  Option<ScriptType>  $valueType
     * @return array<string, Option<ScriptType>>
     */
    private static function singleValueTypes(array $parameters, Option $valueType = new None()): array
    {
        $names = array_slice(array_keys($parameters), 0, 1);

        return array_fill_keys($names, $valueType);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refuseBeforeCommand(int $line, string $words): void
    {
        if ($this->isBeforeCommand) {
            $this->refuse($line, __('scripts.language.validator.refuse_before_command', ['words' => $words]));
        }
    }

    /**
     * The class a trigger waits for, or the name of its type of hook.
     */
    private static function sourceNameOf(RegisteredTrigger $trigger): string
    {
        $source = TriggeredBy::of($trigger->trigger)->source;

        if (is_string($source)) {
            return $source;
        }

        return $source->name;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refuseUnderEvent(int $line, string $words): void
    {
        $isUnderEvent = $this->valuesName->select(self::EVENT_VALUES)->isDefined();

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

        $this->names = $script->names;

        foreach (array_slice($script->globalScopes(), 1) as $scope) {
            $this->refuse($scope->line, __('scripts.language.validator.second_global_scope'));
        }

        foreach ($script->lines as $line) {
            $line->validateWith($this);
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
            $problem = ScriptSyntaxError::at($handler->line, $script->names->triggerProblemWith($handler->triggerName));
            $fixed = $script->names->triggerGroupOf($handler->triggerName)->map(ScriptFix::addUse(...));

            $this->problems[] = $fixed->map($problem->withFix(...))->getOrElse($problem);

            return;
        }

        $trigger = $handler->trigger->get();
        $scopeTypes = $script->scopeNameOf($handler)->flatMap($this->typesOfScope(...))->getOrElse([]);

        $this->actorTypeFrames = [self::sharedTypes($scopeTypes, TriggeredBy::of($trigger->trigger)->recipients)];

        $this->valuesName = new Some($handler->valuesName);
        $this->isBeforeCommand = Reflector::isStrictSubtype(self::sourceNameOf($trigger), Command::class);
        $this->valueNames = self::valueNamesOf($trigger);
        $this->valueTypes = self::valueTypesOf($trigger);
        $this->valueItemTypes = self::valueItemTypesOf($trigger);

        $handler->validateWith($this);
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
            $recipients = TriggeredBy::of($trigger->trigger)->recipients;
            $sharedTypes = array_intersect($scope->get()->scope->recipients(), $recipients);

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
     * @param  RegisteredTrigger  $trigger
     * @return list<string>
     */
    private static function valueNamesOf(RegisteredTrigger $trigger): array
    {
        $properties = Reflector::of(WordOf::of($trigger->trigger)->values)->properties();

        return array_map(static fn (ReflectedProperty $property): string => $property->name(), $properties);
    }

    /**
     * The declared PHP type of each value a trigger gives a script, by its name.
     *
     * @param  RegisteredTrigger  $trigger
     * @return array<string, string>
     */
    private static function valueTypesOf(RegisteredTrigger $trigger): array
    {
        $types = [];

        foreach (Reflector::of(WordOf::of($trigger->trigger)->values)->properties() as $property) {
            $types[$property->name()] = $property->namedType()->getOrElse('mixed');
        }

        return $types;
    }

    /**
     * The declared PHP type of the items of each list value a trigger gives a script, read from the values class's
     * constructor, such as list<string>.
     *
     * @param  RegisteredTrigger  $trigger
     * @return array<string, string>
     */
    private static function valueItemTypesOf(RegisteredTrigger $trigger): array
    {
        $comment = Reflector::of(WordOf::of($trigger->trigger)->values)->constructor()->flatMap(
            static fn (ReflectedMethod $constructor): Option => $constructor->documentationComment(),
        );

        $types = [];

        foreach ($comment as $text) {
            preg_match_all('~@param\s+list<(\w+)>\s+\$(\w+)~', $text, $matches, PREG_SET_ORDER);

            foreach ($matches as [, $itemType, $name]) {
                $types[$name] = $itemType;
            }
        }

        return $types;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validateBlockInScope(array $statements, Option $scopeName = new None()): void
    {
        $types = $scopeName->flatMap($this->typesOfScope(...));
        $held = $this->actorTypes();
        $narrowed = $types->map(self::sharedTypes($held, ?));

        $this->validateBlockFor($statements, $narrowed->getOrElse($held));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validateBlockOutsideScope(array $statements, Option $scopeName = new None()): void
    {
        $types = $scopeName->flatMap($this->typesOfScope(...));
        $held = $this->actorTypes();
        $narrowed = $types->map(self::typesOutside($held, ?));

        $this->validateBlockFor($statements, $narrowed->getOrElse($held));
    }

    /**
     * Validates the statements of a branch that runs only for the types of actor given.
     *
     * @param  list<ScriptNode>  $statements
     * @param  list<string>  $types
     */
    private function validateBlockFor(array $statements, array $types): void
    {
        $this->actorTypeFrames[] = $types;

        $this->validateBlock($statements, []);

        array_pop($this->actorTypeFrames);
    }

    /**
     * The keys of the types of actor the innermost block being validated can run for.
     *
     * @return list<string>
     */
    private function actorTypes(): array
    {
        return array_last($this->actorTypeFrames) ?? throw ScriptValidatorBroken::withoutActorTypes();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function requireActorTypes(array $types, string $words, int $line): void
    {
        $keys = array_map(static fn (string $type): string => ActorKey::of($type)->key, $types);
        $outside = self::typesOutside($this->actorTypes(), $keys);
        $isForEveryType = $keys === [] || $outside === [];

        if ($isForEveryType) {
            return;
        }

        $this->refuseForTypes($keys, $outside, $words, $line);
    }

    /**
     * Adds the problem of a line that works for the types of actor named, in a block that can also run for the types
     * outside them.
     *
     * @param  list<string>  $types
     * @param  list<string>  $outside
     * @param  string  $words
     * @param  int  $line
     */
    private function refuseForTypes(array $types, array $outside, string $words, int $line): void
    {
        $typeList = implode(', ', $types);
        $outsideList = implode(', ', $outside);

        $values = [
            'words' => $words,
            'types' => $typeList,
            'others' => $outsideList,
        ];

        $reason = __('scripts.language.validator.actor_types', $values);

        $this->refuse($line, $reason);
    }

    /**
     * The types of actor of the first list that the second holds too.
     *
     * @param  list<string>  $types
     * @param  list<string>  $kept
     * @return list<string>
     */
    private static function sharedTypes(array $types, array $kept): array
    {
        $shared = array_intersect($types, $kept);

        return array_values($shared);
    }

    /**
     * The types of actor of the first list that the second leaves out.
     *
     * @param  list<string>  $types
     * @param  list<string>  $left
     * @return list<string>
     */
    private static function typesOutside(array $types, array $left): array
    {
        $outside = array_diff($types, $left);

        return array_values($outside);
    }

    /**
     * The keys of the types of actor the scope of that name holds; none for a scope the journal does not have.
     *
     * @param  string  $scopeName
     * @return Option<list<string>>
     */
    private function typesOfScope(string $scopeName): Option
    {
        $scope = $this->names->scopeOf($scopeName);

        return $scope->map(static fn (RegisteredScope $found): array => $found->scope->recipients());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validateBlock(array $statements, array $names): void
    {
        $this->frames[] = $names;

        foreach ($statements as $statement) {
            $statement->validateWith($this);
        }

        array_pop($this->frames);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function defineName(string $name, Option $type = new None()): void
    {
        $last = count($this->frames) - 1;

        $this->frames[$last][$name] = $type;
    }

    /**
     * Whether a block being validated gave the name a value.
     */
    private function isDefinedName(string $name): bool
    {
        return array_any($this->frames, array_key_exists($name, ?));
    }

    /**
     * The type of a name a block gave a value, when the path reads the name itself and its type is known.
     *
     * @param  non-empty-list<string>  $path
     * @return Option<ScriptType>
     */
    private function typeOfName(array $path): Option
    {
        $readsBeyondTheName = count($path) > 1;

        if ($readsBeyondTheName) {
            return None::create();
        }

        $frames = array_reverse($this->frames);
        $frame = array_find($frames, static fn (array $found): bool => array_key_exists($path[0], $found));

        return Option::fromValue($frame)->flatMap(static fn (array $found): Option => $found[$path[0]]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function defineStore(StoreDeclaration $store): void
    {
        foreach ($this->storeProblemOf($store) as $reason) {
            $this->problems[] = self::storeProblem($store, $reason);

            return;
        }

        $this->storeLines[$store->name] = $store->line;

        $this->storeNamesByKept[$store->key()] = $store->name;

        $this->stores[$store->name] = $store->type;

        $this->storeWords[$store->name] = $store->words;

        $this->frames[0][$store->name] = $store->type;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function setStore(string $name, int $line, Option $type = new None()): void
    {
        if (! array_key_exists($name, $this->stores)) {
            $this->refuseSetOfNoStore($name, $line);

            return;
        }

        foreach ($this->stores[$name] as $storeType) {
            $this->validateStoreType($name, $storeType, $line, $type);
        }
    }

    /**
     * Adds a problem when the value has a type other than the store's.
     *
     * @param  string  $name
     * @param  ScriptType  $storeType
     * @param  Option<ScriptType>  $type
     * @param  int  $line
     */
    private function validateStoreType(string $name, ScriptType $storeType, int $line, Option $type = new None()): void
    {
        $isWrongType = $type->filter(static fn (ScriptType $given): bool => $given->isNot($storeType))->isDefined();

        $reason = __('scripts.language.validator.store_type', [
            'name' => $name,
            'type' => $storeType->label(),
        ]);

        if ($isWrongType) {
            $this->refuse($line, $reason);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function clearStore(string $words, string $name, int $line): void
    {
        $declared = Option::fromValue($this->storeWords[$name] ?? null);
        $isDeclaredSo = $declared->filter(static fn (string $found): bool => $found === $words)->isDefined();

        $reason = __('scripts.language.validator.clear_unknown_store', [
            'store' => $words,
            'name' => $name,
        ]);

        if (! $isDeclaredSo) {
            $this->refuse($line, $reason);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validateNewName(string $words, string $name, int $line): void
    {
        if (array_key_exists($name, $this->stores)) {
            $this->refuse($line, __('scripts.language.validator.name_of_store', [
                'name' => $name,
                'words' => $words,
            ]));

            return;
        }

        if ($this->isDefinedName($name)) {
            $this->refuse($line, __('scripts.language.validator.name_taken', [
                'name' => $name,
                'words' => $words,
            ]));
        }
    }

    /**
     * Adds the problem of a SET on a name that is no store: a VAR, which never changes, or a name nothing declares.
     */
    private function refuseSetOfNoStore(string $name, int $line): void
    {
        if ($this->isDefinedName($name)) {
            $this->refuse($line, __('scripts.language.validator.set_of_var', ['name' => $name]));

            return;
        }

        $this->refuse($line, __('scripts.language.validator.unknown_store', ['name' => $name]));
    }

    /**
     * The problem of a store that cannot be declared, with the AS that keeps it under a name of its own.
     */
    private static function storeProblem(StoreDeclaration $store, string $reason): ScriptSyntaxError
    {
        $aliasName = self::aliasOf($store);
        $alias = ' '.self::ALIAS_WORD." {$aliasName}";
        $fix = ScriptFix::writeAtLineEnd($store->line, $alias);

        return ScriptSyntaxError::at($store->line, $reason)->withFix($fix);
    }

    /**
     * A name the store can be kept as beside one that is there already, such as local_reviews.
     */
    private static function aliasOf(StoreDeclaration $store): string
    {
        $firstWord = explode(' ', $store->words)[0];

        return strtolower($firstWord).'_'.$store->keptName;
    }

    /**
     * Why the store cannot be declared: its name is a store's already, or the store is there under another name; none
     * when it can.
     *
     * @param  StoreDeclaration  $store
     * @return Option<string>
     */
    private function storeProblemOf(StoreDeclaration $store): Option
    {
        if (array_key_exists($store->name, $this->stores)) {
            $nameTaken = __('scripts.language.validator.store_name_taken', [
                'name' => $store->name,
                'line' => $this->storeLines[$store->name],
                'words' => $store->words,
                'kept' => $store->keptName,
            ]);

            return new Some($nameTaken);
        }

        $declaredAs = Option::fromValue($this->storeNamesByKept[$store->key()] ?? null);

        return $declaredAs->map(fn (string $found): string => __('scripts.language.validator.store_twice', [
            'line' => $this->storeLines[$found],
            'name' => $found,
        ]));
    }
}
