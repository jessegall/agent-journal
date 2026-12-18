<?php

declare(strict_types=1);

namespace App\Engine\Bus\Middleware;

use App\Engine\Actors\ActorResolver;
use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandCall;
use App\Engine\Bus\Contracts;
use App\Engine\Bus\Exceptions\TargetUnresolved;
use App\Engine\Domains\DomainModel;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\ReflectedProperty;
use Closure;
use Override;

/**
 * The bus's first middleware, which turns a command into the arguments of its handler. It loads and locks every root
 * the command targets, finds every child through its root, makes the command's actor and every actor target, and binds
 * them, the Data and the command to the parameters of handle().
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
        $values = $this->valuesOf($call->command);
        $handler = $this->reflectors->make($call->handler);
        $parameters = $handler->method('handle')->parameters();
        $arguments = [];

        foreach ($parameters as $parameter) {
            $arguments[] = $this->argumentFor($parameter, $call, $values);
        }

        return $arguments;
    }

    /**
     * Every bound value of the command by the handle() parameter name it fills.
     *
     * @param  Command  $command
     * @return array<string, mixed>
     */
    private function valuesOf(Command $command): array
    {
        $values = [];
        $children = [];
        $targets = [];
        $root = null;

        foreach ($this->publicPropertiesOf($command) as $property) {
            foreach ($property->findAttribute(AuthenticatedActor::class) as $authenticated) {
                $values['actor'] = $authenticated->actorIn($command, $this->actors);
            }

            foreach ($property->findAttribute(Target::class) as $target) {
                $resolved = $target->targetIn($command, $this->actors);

                $values[$target->parameterName()] = $resolved;

                $targets[$target->propertyName()] = $resolved;

                $root ??= $resolved instanceof RootModel ? $resolved : null;
            }

            array_push($children, ...$property->findAttribute(Child::class));
        }

        foreach ($children as $child) {
            $under = $child->parentIn($targets)->getOrElse($root);

            $values[$child->parameterName()] = $child->childIn($command, self::rootFor($command, $child, $under));
        }

        return $values;
    }

    /**
     * The root target a child is found under, or an Option of it; refused when the command targets none.
     *
     * @param  Command  $command
     * @param  Child  $child
     * @param  RootModel|Option<RootModel>|null  $root
     * @return RootModel|Option<RootModel>
     */
    private static function rootFor(
        Command $command,
        Child $child,
        RootModel|Option|null $root = null,
    ): RootModel|Option {
        if ($root === null) {
            throw TargetUnresolved::childWithoutRoot($command::class, $child->propertyName());
        }

        return $root;
    }

    /**
     * The value for one handler parameter: a resolved target, the data, the actor or the command.
     *
     * @param  ReflectedParameter  $parameter
     * @param  CommandCall  $call
     * @param  array<string, mixed>  $values
     * @return mixed
     */
    private function argumentFor(ReflectedParameter $parameter, CommandCall $call, array $values): mixed
    {
        $name = $parameter->name();

        if (array_key_exists($name, $values)) {
            return self::shapedFor($parameter, $values[$name]);
        }

        $class = $parameter->type()
            ->filter(self::namesClass(...))
            ->map(self::classOf(...))
            ->getOrThrow(TargetUnresolved::unboundParameter($call->handler, $name));

        if ($call->command instanceof $class) {
            return $call->command;
        }

        foreach ($this->publicPropertiesOf($call->command) as $property) {
            $value = $property->readFrom($call->command);

            if ($value instanceof $class) {
                return $value;
            }
        }

        throw TargetUnresolved::unboundParameter($call->handler, $name);
    }

    /**
     * The value as the parameter takes it: a model's resource for a parameter of another domain, which types the record
     * as its resource, else the value itself.
     */
    private static function shapedFor(ReflectedParameter $parameter, mixed $value): mixed
    {
        if (! $value instanceof DomainModel) {
            return $value;
        }

        $refusesModel = $parameter->type()->filterNot(static fn (DeclaredType $type): bool => $type->accepts($value))->isDefined();

        if ($refusesModel) {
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
