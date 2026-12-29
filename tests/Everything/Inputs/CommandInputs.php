<?php

declare(strict_types=1);

namespace Tests\Everything\Inputs;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandBuilder;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use BackedEnum;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;

/**
 * Makes the inputs of a command from its constructor: the records it names, its Data by the rules of that, and the rest
 * by its type.
 */
final readonly class CommandInputs
{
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
        $target = $this->targetOf($command);

        foreach (self::parametersOf($command) as $parameter) {
            foreach ($parameter->typeAssignableTo(Data::class) as $data) {
                $rules = [...$rules, ...$this->rulesOfData($data)];

                continue 2;
            }

            $argument = CommandBuilder::argumentOf($parameter->name());
            $record = $this->recordFor($parameter, $target);

            if ($record->isDefined()) {
                $given[$argument] = $parameter->isArray() ? [$record->get()] : $record->get();

                continue;
            }

            $rules[$parameter->name()] = self::rulesOf($parameter);
        }

        return $this->inputs->of([...$rules, ...array_diff_key($heard, $given)], $given);
    }

    /**
     * The record the address of the command names; none for a command without one.
     *
     * @param  class-string<Command>  $command
     * @return Option<string>
     */
    public function targetOf(string $command): Option
    {
        foreach (self::parametersOf($command) as $parameter) {
            if ($parameter->hasAttribute(Target::class)) {
                return $this->recordFor($parameter, new None());
            }
        }

        return new None();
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

        return [$need, match (true) {
            $parameter->isBoolean() => 'boolean',
            $parameter->isInteger() => 'integer',
            $parameter->isArray() => 'array',
            default => 'string',
        }];
    }

    /**
     * @param  class-string<Command>  $command
     * @return list<ReflectedParameter>
     */
    private static function parametersOf(string $command): array
    {
        return Reflector::of($command)->constructor()
            ->map(static fn (ReflectedMethod $constructor): array => $constructor->parameters())
            ->getOrElse([]);
    }
}
