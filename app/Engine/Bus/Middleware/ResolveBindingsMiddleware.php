<?php

declare(strict_types=1);

namespace App\Engine\Bus\Middleware;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandEnvelope;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts;
use App\Engine\Bus\Exceptions\TargetUnresolved;
use App\Engine\Domains\RootModel;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\ReflectedProperty;
use Closure;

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
    public function handle(CommandEnvelope $envelope, Closure $next): mixed
    {
        $arguments = $this->argumentsFor($envelope->command, $envelope->handler);

        return $next($envelope->withArguments($arguments));
    }

    /**
     * The arguments of the handler's handle() for the command, in order.
     *
     * @param  class-string<CommandHandler>  $handler
     * @return list<mixed>
     */
    private function argumentsFor(Command $command, string $handler): array
    {
        $values = $this->valuesOf($command);
        $parameters = $this->reflectors->make($handler)->method('handle')->parameters();

        $arguments = [];

        foreach ($parameters as $parameter) {
            $arguments[] = $this->argumentFor($parameter, $command, $values, $handler);
        }

        return $arguments;
    }

    /**
     * Every bound value of the command by the handle() parameter name it fills.
     *
     * @return array<string, mixed>
     */
    private function valuesOf(Command $command): array
    {
        $values = [];
        $children = [];
        $root = null;

        foreach ($this->publicPropertiesOf($command) as $property) {
            foreach ($property->findAttribute(AuthenticatedActor::class) as $authenticated) {
                $values['actor'] = $authenticated->actorIn($command, $this->actors);
            }

            foreach ($property->findAttribute(Target::class) as $target) {
                $resolved = $target->targetIn($command, $this->actors);
                $values[$target->parameterName()] = $resolved;
                $root ??= $resolved instanceof RootModel ? $resolved : null;
            }

            array_push($children, ...$property->findAttribute(Child::class));
        }

        foreach ($children as $child) {
            $values[$child->parameterName()] = $child->childIn($command, self::rootFor($command, $child, $root));
        }

        return $values;
    }

    /**
     * The root target a child is found under; refused when the command targets none.
     */
    private static function rootFor(Command $command, Child $child, RootModel|null $root = null): RootModel
    {
        if ($root === null) {
            throw TargetUnresolved::childWithoutRoot($command::class, $child->property->name());
        }

        return $root;
    }

    /**
     * The value for one handler parameter: a resolved target, the data, the actor or the command.
     *
     * @param  array<string, mixed>  $values
     * @return mixed
     */
    private function argumentFor(ReflectedParameter $parameter, Command $command, array $values, string $handler): mixed
    {
        $name = $parameter->name();

        if (array_key_exists($name, $values)) {
            return $values[$name];
        }

        $class = $parameter->type()
            ->filter(self::namesClass(...))
            ->map(self::classOf(...))
            ->getOrThrow(TargetUnresolved::unboundParameter($handler, $name));

        if ($command instanceof $class) {
            return $command;
        }

        foreach ($this->publicPropertiesOf($command) as $property) {
            $value = $property->readFrom($command);

            if ($value instanceof $class) {
                return $value;
            }
        }

        throw TargetUnresolved::unboundParameter($handler, $name);
    }

    /**
     * The command's public instance properties.
     *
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
