<?php

declare(strict_types=1);

namespace Tests\Everything\Inputs;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;

/**
 * Makes the inputs of a command from its constructor: the records it names, its Data by the rules of that, and the rest
 * by its type.
 */
final readonly class CommandInputs
{
    /**
     * The commands that do nothing for an id of nobody, as what they stop may be over by then.
     */
    private const array TAKES_GONE = ['StopExtensionInstallCommand'];

    /**
     * The commands that do nothing when a visitor comment is absent from the artifact.
     */
    private const array TAKES_ABSENT_COMMENT = ['RemoveVisitorCommentCommand', 'SendVisitorCommentCommand'];

    public function __construct(private RuleInputs $inputs, private RecordFinder $records) {}

    /**
     * The inputs of the command.
     *
     * @param  class-string<Command>  $command
     * @param  array<string, mixed>  $heard  the rules by which it refused so far
     * @return list<CallInput>
     */
    public function of(string $command, array $heard = []): array
    {
        $rules = [];
        $given = [];
        $known = [];
        $target = $this->targetOf($command);
        $classes = $this->classesOf($command);
        $together = $this->together($command);

        foreach (self::parametersOf($command) as $parameter) {
            foreach ($parameter->typeAssignableTo(Data::class) as $data) {
                $rules = [...$rules, ...$this->rulesOfData($data)];

                continue 2;
            }

            $argument = CommandBuilder::argumentOf($parameter->name());

            $record = Option::fromValue($together[$argument] ?? null)
                ->orElse($this->recordFor($parameter, $target));

            if ($record->isDefined() && $parameter->typeAssignableTo(Option::class)->isDefined()) {
                $rules[$argument] = ['sometimes', 'string'];

                $known[$argument] = $record->get();

                continue;
            }

            if ($record->isDefined()) {
                $given[$argument] = $parameter->isArray() ? [$record->get()] : $record->get();

                continue;
            }

            $rules[$parameter->name()] = self::rulesOf($parameter);
        }

        $rules = [...$rules, ...array_diff_key($heard, $given)];

        $ofData = array_filter(
            array_combine(array_keys($rules), array_map(CommandBuilder::argumentOf(...), array_keys($rules))),
            static fn (string $argument, string $field): bool => $argument !== $field && isset($together[$argument]),
            ARRAY_FILTER_USE_BOTH,
        );

        $known = [
            ...$known,
            ...array_map(static fn (string $argument): string => $together[$argument], $ofData),
            ...$this->records->seenValues(array_keys($rules), $together, $classes),
        ];

        $noted = $this->records->notedFor(class_basename($command));

        if (isset($noted['target'])) {
            // The record of the address stands in the form under its own name too.
            $noted[self::targetNameOf($command)] = $noted['target'];
        }

        unset($noted['target']);

        $inputs = $this->inputs->of($rules, [...$given, ...$noted], $known);

        $name = class_basename($command);

        return array_map(
            static fn (CallInput $input): CallInput => self::mayTakeMissing($name, $input)
                ? new CallInput($input->name, $input->values, $input->isValid)
                : $input,
            $inputs,
        );
    }

    /**
     * Whether the action allows a missing record for this input.
     */
    private static function mayTakeMissing(string $name, CallInput $input): bool
    {
        return in_array($name, self::TAKES_GONE, true)
            || ($input->name === 'comment an id of another type'
                && in_array($name, self::TAKES_ABSENT_COMMENT, true));
    }

    /**
     * The record the address of the command names; none for a command without one.
     *
     * @param  class-string<Command>  $command
     * @return Option<string>
     */
    public function targetOf(string $command): Option
    {
        $noted = $this->records->notedFor(class_basename($command))['target'] ?? null;

        if ($noted !== null) {
            return new Some($noted);
        }

        foreach (self::parametersOf($command) as $parameter) {
            if ($parameter->hasAttribute(Target::class) && ! $this->isLeftOut($parameter)) {
                $argument = CommandBuilder::argumentOf($parameter->name());

                return Option::fromValue($this->together($command)[$argument] ?? null)
                    ->orElse($this->recordFor($parameter, new None()));
            }
        }

        return new None();
    }

    /**
     * The short name of the record the address of the command names.
     *
     * @param  class-string<Command>  $command
     * @return string
     */
    private static function targetNameOf(string $command): string
    {
        $target = array_find(
            self::parametersOf($command),
            static fn (ReflectedParameter $parameter): bool => $parameter->hasAttribute(Target::class),
        );

        if ($target === null) {
            return 'target';
        }

        return CommandBuilder::argumentOf($target->name());
    }

    /**
     * Whether the record is one the command can do without, which it does at the first turn.
     */
    private function isLeftOut(ReflectedParameter $parameter): bool
    {
        return $parameter->typeAssignableTo(Option::class)->isDefined() && $this->records->isAtFirstTurn();
    }

    /**
     * The target of the command with the other records it names that belong to it, by their short names; none for a
     * command without a target of its own.
     *
     * @param  class-string<Command>  $command
     * @return array<string, string>
     */
    private function together(string $command): array
    {
        $classes = $this->classesOf($command);
        $names = array_keys($classes);

        foreach (self::parametersOf($command) as $parameter) {
            $argument = CommandBuilder::argumentOf($parameter->name());

            if ($argument !== $parameter->name() && ! Target::isActorAt($parameter)) {
                $names[] = $argument;
            }

            foreach ($parameter->typeAssignableTo(Data::class) as $data) {
                array_push($names, ...self::recordNamesOf($data));
            }
        }

        if ($classes === []) {
            return [];
        }

        return $this->records->together(array_values(array_unique($names)), $classes);
    }

    /**
     * The short names of the records the Data asks for, each by its id.
     *
     * @param  class-string<Data>  $data
     * @return list<string>
     */
    private static function recordNamesOf(string $data): array
    {
        $names = array_map(
            static fn (ReflectedParameter $parameter): string => $parameter->name(),
            self::parametersOf($data),
        );

        $ids = array_filter($names, static fn (string $name): bool => CommandBuilder::argumentOf($name) !== $name);

        return array_values(array_map(CommandBuilder::argumentOf(...), $ids));
    }

    /**
     * The classes of the records the command says it takes, the target first, by their short names.
     *
     * @param  class-string<Command>  $command
     * @return array<string, class-string<Model>>
     */
    private function classesOf(string $command): array
    {
        $targets = [];
        $children = [];

        foreach (self::parametersOf($command) as $parameter) {
            $argument = CommandBuilder::argumentOf($parameter->name());

            foreach (Child::classOf($parameter) as $class) {
                $children[$argument] = $class;
            }

            foreach (Target::isActorAt($parameter) ? [] : Target::recordClassOf($parameter) as $class) {
                $targets[$argument] = $class;
            }
        }

        if ($targets === []) {
            return [];
        }

        return [...$targets, ...$children];
    }

    /**
     * The rules of the Data, with those that come with the values it is filled with, such as the type of a trigger.
     *
     * @param  class-string<Data>  $data
     * @return array<string, mixed>
     */
    private function rulesOfData(string $data): array
    {
        $rules = $data::getValidationRules([]);

        foreach ($this->inputs->of($rules) as $input) {
            if ($input->name === 'everything filled in') {
                return [...$rules, ...$data::getValidationRules($input->values)];
            }
        }

        return $rules;
    }

    /**
     * The id of a record of the class the parameter stands for, else of the type it is named after.
     *
     * @param  ReflectedParameter  $parameter
     * @param  Option<string>  $target  the record the command is for, whose children go first
     * @return Option<string>
     */
    private function recordFor(ReflectedParameter $parameter, Option $target): Option
    {
        if (Target::isActorAt($parameter)) {
            return $this->records->agentActorId();
        }

        foreach (Child::classOf($parameter) as $class) {
            return $target->flatMap(fn (string $id): Option => $this->records->childOf($class, $id))
                ->orElse($this->records->idOfClass($class));
        }

        foreach (Target::recordClassOf($parameter) as $class) {
            return $this->records->idOfClass($class);
        }

        if (CommandBuilder::argumentOf($parameter->name()) === $parameter->name()) {
            return new None();
        }

        return $this->records->idFor($parameter->name());
    }

    /**
     * The rules a value of the type of the parameter keeps to.
     *
     * @param  ReflectedParameter  $parameter
     * @return list<mixed>
     */
    private static function rulesOf(ReflectedParameter $parameter): array
    {
        $isOption = $parameter->typeAssignableTo(Option::class)->isDefined();
        $need = $isOption || $parameter->hasDefaultValue() ? 'sometimes' : 'required';

        foreach ($parameter->typeAssignableTo(BackedEnum::class) as $enum) {
            return [$need, Rule::enum($enum)];
        }

        return [
            $need,
            match (true) {
                $parameter->isBoolean() => 'boolean',
                $parameter->isInteger() => 'integer',
                $parameter->isArray() => 'array',
                default => 'string',
            },
        ];
    }

    /**
     * @param  class-string<Command|Data>  $command
     * @return list<ReflectedParameter>
     */
    private static function parametersOf(string $command): array
    {
        return Reflector::of($command)->constructor()
            ->map(static fn (ReflectedMethod $constructor): array => $constructor->parameters())
            ->getOrElse([]);
    }
}
