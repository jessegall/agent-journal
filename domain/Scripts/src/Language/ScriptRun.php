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
    private const string ACTOR_ID = 'actorId';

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
     */
    public function commandOf(string $class, array $values): Command
    {
        $withActor = [
            self::ACTOR_ID => $this->actorId,
            ...$values,
        ];

        $parameters = self::parametersOf($class);
        $named = array_map(static fn (ReflectedParameter $parameter): string => $parameter->name(), $parameters);
        $rest = array_diff_key($withActor, array_flip($named));
        $arguments = [];

        foreach ($parameters as $parameter) {
            $arguments[$parameter->name()] = self::argumentOf($parameter, $withActor, $rest);
        }

        return new $class(...$arguments);
    }

    /**
     * The value for a command parameter: a Data parameter built from the unnamed values, or the named one.
     *
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $rest
     */
    private static function argumentOf(ReflectedParameter $parameter, array $values, array $rest): mixed
    {
        $type = $parameter->type()->map(static fn ($declared): string => $declared->name())->getOrElse('');

        if ($type !== '' && Reflector::isTypeAssignableTo($type, Data::class)) {
            return $type::from($rest);
        }

        return $values[$parameter->name()] ?? null;
    }

    /**
     * The constructor parameters of the command class.
     *
     * @return list<ReflectedParameter>
     */
    private static function parametersOf(string $class): array
    {
        $constructor = Reflector::of($class)->constructor();

        return $constructor->map(static fn ($method): array => $method->parameters())->getOrElse([]);
    }
}
