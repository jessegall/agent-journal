<?php

declare(strict_types=1);

namespace App\Engine\Bus\Middleware;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\KeyedActor;
use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandEnvelope;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandMiddleware as CommandMiddlewareContract;
use App\Engine\Bus\Exceptions\ActorRefused;
use App\Engine\Bus\Exceptions\TargetUnresolved;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\DomainModel;
use App\Engine\Domains\RootModel;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use Closure;

/**
 * The bus's first middleware, which turns a command into the arguments of its handler. It loads and locks every root
 * the command targets, finds every child through its root, makes the command's actor and every actor target, and binds
 * them, the Data and the command to the parameters of handle().
 */
final readonly class ResolveBindingsMiddleware implements CommandMiddlewareContract
{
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
        $parameters = Reflector::of($handler)->method('handle')->parameters();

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

        foreach (self::publicPropertiesOf($command) as $property) {
            $value = $property->readFrom($command);
            $name = $property->name();

            foreach ($property->attributes(AuthenticatedActor::class)->first() as $authenticated) {
                $values['actor'] = $this->actorOf($command, $value, $authenticated->type);
            }

            foreach ($property->attributes(Target::class)->first() as $target) {
                $resolved = $this->targetOf($command, $name, $target->class, $value);
                $values[self::parameterName($name)] = $resolved;
                $root ??= $resolved instanceof RootModel ? $resolved : null;
            }

            foreach ($property->attributes(Child::class)->first() as $child) {
                $children[$name] = [
                    $child->class,
                    $value,
                ];
            }
        }

        foreach ($children as $name => [$class, $id]) {
            if (! $root instanceof DomainModel) {
                throw TargetUnresolved::childWithoutRoot($command::class, $name);
            }

            /**
             * @var class-string<ChildModel> $class
             */
            $values[self::parameterName($name)] = $class::findLockedUnder($root, $id);
        }

        return $values;
    }

    /**
     * The actor with the id, refused when it is not of the type.
     *
     * @param  class-string<Actor>  $type
     * @return Actor
     */
    private function actorOf(Command $command, string $id, string $type): Actor
    {
        $actor = new KeyedActor($id);

        if (! Reflector::of($type)->isInstance($actor)) {
            throw ActorRefused::notOfType($command::class, $type);
        }

        return $actor;
    }

    /**
     * The model or actor a target property's value stands for, or a list of them.
     */
    private function targetOf(Command $command, string $property, string $class, mixed $value): mixed
    {
        if (is_array($value)) {
            $targets = [];

            foreach ($value as $each) {
                $targets[] = $this->targetOf($command, $property, $class, $each);
            }

            return $targets;
        }

        if (Reflector::matchesType($class, Actor::class)) {
            return new KeyedActor((string) $value);
        }

        if (Reflector::isStrictSubtype($class, RootModel::class)) {
            return $class::findLockedOrFail((string) $value);
        }

        throw TargetUnresolved::unknownType($command::class, $property, $class);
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
            ->getOrElse('');

        if ($class === '') {
            throw TargetUnresolved::unboundParameter($handler, $name);
        }

        if ($command instanceof $class) {
            return $command;
        }

        foreach (self::publicPropertiesOf($command) as $property) {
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
    private static function publicPropertiesOf(Command $command): array
    {
        return array_values(array_filter(Reflector::of($command)->properties(), self::isPublicInstance(...)));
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

    /**
     * The handle() parameter a target property fills: its name without the Id or Ids it ends in
     * (inboxId fills $inbox, memberIds fills $members).
     */
    private static function parameterName(string $property): string
    {
        $name = (string) preg_replace('/Ids$/', 's', $property);

        return (string) preg_replace('/Id$/', '', $name);
    }
}
