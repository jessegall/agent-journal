<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Bus\Command;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use Spatie\LaravelData\Data;

/**
 * One run of a script's handlers: the objects its statements read and the agent its commands are dispatched as.
 */
final readonly class ScriptRun
{
    private const string AUTHENTICATED_ACTOR_ID = 'authenticatedActorId';

    /**
     * @param  array<string, mixed>  $objects
     */
    public function __construct(public array $objects, public string $actorId) {}

    /**
     * The command built from its named values as the agent; a Data parameter is filled from the values the command
     * itself does not name.
     *
     * @param  class-string<Command>  $class
     * @param  array<string, mixed>  $values
     * @return Command
     */
    public function buildCommand(string $class, array $values): Command
    {
        $withActor = [
            self::AUTHENTICATED_ACTOR_ID => $this->actorId,
            ...$values,
        ];

        $parameters = self::parametersOf($class);
        $arguments = self::argumentsOf($parameters, $withActor);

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
