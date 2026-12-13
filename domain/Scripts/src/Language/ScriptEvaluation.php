<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Bus\Command;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use App\Engine\States\ContextLine;
use App\Engine\States\StateResponse;
use Spatie\LaravelData\Data;
use Throwable;

/**
 * What a script reads while it runs, and what its statements give: lines, refusals and commands.
 *
 * @phpstan-type ScriptOutput ContextLine|StateResponse|Command
 */
final readonly class ScriptEvaluation
{
    /**
     * @param  array<string, mixed>  $objects
     */
    public function __construct(private array $objects) {}

    /**
     * The value of the field at the path; a path nothing holds reads as null.
     *
     * @param  list<string>  $path
     * @return mixed
     */
    public function valueAt(array $path): mixed
    {
        $value = $this->objects;

        foreach ($path as $name) {
            $value = is_array($value) && array_key_exists($name, $value) ? $value[$name] : null;
        }

        return $value;
    }

    /**
     * The text as a line the agent reads.
     */
    public function lineOf(string $text): ContextLine
    {
        return new ContextLine($text);
    }

    /**
     * The refusal of the hook for a condition that does not hold.
     */
    public function refusalOf(string $conditionText): StateResponse
    {
        return StateResponse::deny(__('scripts.language.evaluation.refusal_of.reason', ['condition_text' => $conditionText]));
    }

    /**
     * The command, which the agent runs, or a line saying why it could not be built.
     *
     * @param  array<string, mixed>  $values
     * @return Command|ContextLine
     */
    public function commandOf(string $class, array $values): Command|ContextLine
    {
        if (! Reflector::isStrictSubtype($class, Command::class)) {
            return $this->failureOf($class, __('scripts.language.evaluation.command_of.failure_of', ['class' => $class]));
        }

        try {
            return $this->buildCommand($class, $values);
        } catch (Throwable $failure) {
            return $this->failureOf($class, $failure->getMessage());
        }
    }

    /**
     * The line that says why a command could not be built.
     */
    private function failureOf(string $class, string $reason): ContextLine
    {
        return new ContextLine(__('scripts.language.evaluation.failure_of.text', [
            'class' => $class,
            'reason' => $reason,
        ]));
    }

    /**
     * The command built from its named values; a Data parameter is filled from the values the command
     * itself does not name.
     *
     * @param  class-string<Command>  $class
     * @param  array<string, mixed>  $values
     * @return Command
     */
    private function buildCommand(string $class, array $values): Command
    {
        $parameters = self::parametersOf($class);
        $arguments = self::argumentsOf($parameters, $values);

        return new $class(...$arguments);
    }

    /**
     * The command's arguments by parameter name, the values no parameter names handed to the one that takes the rest.
     *
     * @param  list<ReflectedParameter>  $parameters
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function argumentsOf(array $parameters, array $values): array
    {
        $named = array_map(static fn (ReflectedParameter $parameter): string => $parameter->name(), $parameters);
        $namedKeys = array_flip($named);
        $rest = array_diff_key($values, $namedKeys);
        $arguments = [];

        foreach ($parameters as $parameter) {
            $arguments[$parameter->name()] = self::argumentOf($parameter, $values, $rest);
        }

        return $arguments;
    }

    /**
     * The value for a command parameter: a Data parameter built from the unnamed values, or the named one.
     *
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $rest
     * @return mixed
     */
    private static function argumentOf(ReflectedParameter $parameter, array $values, array $rest): mixed
    {
        foreach ($parameter->typeAssignableTo(Data::class) as $dataClass) {
            return $dataClass::from($rest);
        }

        return $values[$parameter->name()] ?? null;
    }

    /**
     * The constructor parameters of the command class.
     *
     * @param  class-string<Command>  $class
     * @return list<ReflectedParameter>
     */
    private static function parametersOf(string $class): array
    {
        $constructor = Reflector::of($class)->constructor();

        return $constructor->map(static fn ($method): array => $method->parameters())->getOrElse([]);
    }
}
