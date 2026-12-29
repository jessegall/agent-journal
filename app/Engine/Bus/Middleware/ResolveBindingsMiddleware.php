<?php

declare(strict_types=1);

namespace App\Engine\Bus\Middleware;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandCall;
use App\Engine\Bus\Contracts;
use App\Engine\Bus\Exceptions\TargetUnresolved;
use App\Engine\Bus\RootRegistry;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainModel;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\ReflectedProperty;
use Closure;
use Override;

/**
 * Turns a command into the arguments of its handler, as the last middleware of the bus. It loads every root
 * the command targets, finds every child through its root, makes the command's actor and every actor target, and binds
 * them, the Data, what was staged and the command to the parameters of handle().
 */
final readonly class ResolveBindingsMiddleware implements Contracts\CommandMiddleware
{
    public function __construct(private ActorResolver $actors, private ReflectorFactory $reflectors) {}

    /**
     * Resolves the command's targets and passes them to the handler as its arguments.
     */
    #[Override]
    public function handle(CommandCall $call, Closure $next): mixed
    {
        $arguments = $this->argumentsFor($call);

        return $next($call->withArguments($arguments));
    }

    /**
     * The arguments of the handler's handle() for the command, in order.
     *
     * @param  CommandCall  $call
     * @return list<mixed>
     */
    private function argumentsFor(CommandCall $call): array
    {
        $properties = $this->publicPropertiesOf($call->command);
        $values = $this->valuesOf($call, $properties);
        $handler = $this->reflectors->make($call->handler);
        $parameters = $handler->method('handle')->parameters();
        $arguments = [];

        foreach ($parameters as $parameter) {
            $arguments[] = $this->argumentFor($parameter, $call, $values, $properties);
        }

        return $arguments;
    }

    /**
     * Every bound value of the command by the handle() parameter name it fills.
     *
     * @param  CommandCall  $call
     * @param  list<ReflectedProperty>  $properties
     * @return array<string, mixed>
     */
    private function valuesOf(CommandCall $call, array $properties): array
    {
        $command = $call->command;
        $values = [];
        $children = [];
        $targets = [];
        $root = new None();
        $roots = RootRegistry::of($this->rootIdsOf($command, $properties));

        foreach ($properties as $property) {
            foreach ($property->findAttribute(AuthenticatedActor::class) as $authenticated) {
                $values['actor'] = $call->actor->getOrCall(
                    fn (): Actor => $authenticated->actorIn($command, $this->actors),
                );
            }

            foreach ($property->findAttribute(Target::class) as $target) {
                $resolved = $target->targetIn($command, $roots, $this->actors);

                $values[$target->parameterName()] = $resolved;

                $targets[$target->propertyName()] = $resolved;

                if ($root->isEmpty() && $resolved instanceof RootModel) {
                    $root = new Some($resolved);
                }
            }

            array_push($children, ...$property->findAttribute(Child::class));
        }

        foreach ($children as $child) {
            $under = $child->parentIn($targets)->orElse($root)->getOrThrow(
                TargetUnresolved::childWithoutRoot($command::class, $child->propertyName()),
            );

            $values[$child->parameterName()] = $child->childIn($command, $under);
        }

        return $values;
    }

    /**
     * The ids of every root the command works on, by their class.
     *
     * @param  Command  $command
     * @param  list<ReflectedProperty>  $properties
     * @return array<class-string<RootModel>, list<string>>
     */
    private function rootIdsOf(Command $command, array $properties): array
    {
        $ids = [$command->furtherRootIds()];

        foreach ($properties as $property) {
            foreach ($property->findAttribute(Target::class) as $target) {
                $ids[] = $target->rootIdsIn($command);
            }
        }

        return array_merge_recursive(...$ids);
    }

    /**
     * The value for one handler parameter: a resolved target, the data, the actor or the command.
     *
     * @param  ReflectedParameter  $parameter
     * @param  CommandCall  $call
     * @param  array<string, mixed>  $values
     * @param  list<ReflectedProperty>  $properties
     * @return mixed
     */
    private function argumentFor(
        ReflectedParameter $parameter,
        CommandCall $call,
        array $values,
        array $properties,
    ): mixed {
        $name = $parameter->name();

        if (array_key_exists($name, $values)) {
            return self::shapedFor($parameter, $call->handler, $values[$name]);
        }

        $class = $parameter->type()
            ->filter(self::namesClass(...))
            ->map(self::classOf(...))
            ->getOrThrow(TargetUnresolved::unboundParameter($call->handler, $name));

        if ($call->command instanceof $class) {
            return $call->command;
        }

        foreach ($properties as $property) {
            $value = $property->readFrom($call->command);

            if ($value instanceof $class) {
                return $value;
            }
        }

        foreach ($call->staged as $staged) {
            if ($staged instanceof $class) {
                return $staged;
            }
        }

        throw TargetUnresolved::unboundParameter($call->handler, $name);
    }

    /**
     * The value as the parameter takes it: a model's resource for a parameter of another domain, which types the record
     * as its resource, also for each record of an Option or a list, else the value itself.
     */
    private static function shapedFor(ReflectedParameter $parameter, string $handler, mixed $value): mixed
    {
        if ($value instanceof Option) {
            return $value->map(self::recordFor($handler, ?));
        }

        if (is_array($value)) {
            return array_map(self::recordFor($handler, ?), $value);
        }

        if (! $value instanceof DomainModel) {
            return $value;
        }

        $refusingType = $parameter->type()->filterNot(static fn (DeclaredType $type): bool => $type->accepts($value));

        if ($refusingType->isDefined()) {
            return $value->asResource();
        }

        return $value;
    }

    /**
     * The record as a handler gets it out of an Option or a list: its resource in another domain, when that domain's API
     * gives the record, else the value itself.
     */
    private static function recordFor(string $handler, mixed $value): mixed
    {
        if ($value instanceof ApiRecordProvider && DomainFolder::of($value::class) !== DomainFolder::of($handler)) {
            return $value->asResource();
        }

        return $value;
    }

    /**
     * The command's public instance properties.
     *
     * @param  Command  $command
     * @return list<ReflectedProperty>
     */
    private function publicPropertiesOf(Command $command): array
    {
        $properties = $this->reflectors->make($command)->properties();

        return array_values(array_filter($properties, self::isPublicInstance(...)));
    }

    /**
     * Whether the property is public and not static.
     */
    private static function isPublicInstance(ReflectedProperty $property): bool
    {
        return $property->isPublic() && ! $property->isStatic();
    }

    /**
     * Whether the type names a class.
     */
    private static function namesClass(DeclaredType $type): bool
    {
        return $type->namesClass();
    }

    /**
     * The class the type names.
     */
    private static function classOf(DeclaredType $type): string
    {
        return $type->className();
    }
}
