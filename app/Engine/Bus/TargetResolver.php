<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\KeyedActor;
use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Exceptions\ActorRefused;
use App\Engine\Bus\Exceptions\TargetUnresolved;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\DomainModel;
use App\Engine\Domains\RootModel;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionProperty;

/**
 * The bus's middleware step that turns a command into the arguments of its handler: it loads and locks every root the
 * command targets, finds every child through its root, makes the command's actor and every actor target, and binds
 * them, the Data and the command to handle()'s parameters.
 */
final readonly class TargetResolver
{
    /**
     * The arguments of the handler's handle() for the command, in order.
     *
     * @param  class-string<CommandHandler>  $handler
     * @return list<mixed>
     */
    public function argumentsFor(Command $command, string $handler): array
    {
        $values = $this->valuesOf($command);
        $parameters = new ReflectionClass($handler)->getMethod('handle')->getParameters();

        return array_map(fn (ReflectionParameter $parameter) => $this->argumentFor($parameter, $command, $values, $handler), $parameters);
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

        foreach (new ReflectionClass($command)->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            $value = $property->getValue($command);

            foreach ($property->getAttributes(AuthenticatedActor::class) as $attribute) {
                $values['actor'] = $this->actorOf($command, $value, $attribute->newInstance()->kind);
            }

            foreach ($property->getAttributes(Target::class) as $attribute) {
                $class = $attribute->newInstance()->class;
                $resolved = $this->targetOf($command, $property->getName(), $class, $value);
                $values[self::parameterName($property->getName())] = $resolved;
                $root ??= $resolved instanceof RootModel ? $resolved : null;
            }

            foreach ($property->getAttributes(Child::class) as $attribute) {
                $children[$property->getName()] = [$attribute->newInstance()->class, $value];
            }
        }

        foreach ($children as $name => [$class, $id]) {
            if (! $root instanceof DomainModel) {
                throw TargetUnresolved::childWithoutRoot($command::class, $name);
            }

            /** @var class-string<ChildModel> $class */
            $values[self::parameterName($name)] = $class::lockedUnder($root, $id);
        }

        return $values;
    }

    private function actorOf(Command $command, string $key, string $kind): Actor
    {
        $actor = new KeyedActor($key);

        if (! $actor instanceof $kind) {
            throw ActorRefused::notOfKind($command::class, $kind);
        }

        return $actor;
    }

    private function targetOf(Command $command, string $property, string $class, mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn (string $each) => $this->targetOf($command, $property, $class, $each), array_values($value));
        }

        if (is_a($class, Actor::class, true)) {
            return new KeyedActor((string) $value);
        }

        if (is_subclass_of($class, RootModel::class)) {
            return $class::lockedFind((string) $value);
        }

        throw TargetUnresolved::unknownKind($command::class, $property, $class);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function argumentFor(ReflectionParameter $parameter, Command $command, array $values, string $handler): mixed
    {
        $name = $parameter->getName();

        if (array_key_exists($name, $values)) {
            return $values[$name];
        }

        $type = $parameter->getType();
        $class = $type instanceof ReflectionNamedType ? $type->getName() : '';

        if ($command instanceof $class) {
            return $command;
        }

        foreach (new ReflectionClass($command)->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            $value = $property->getValue($command);

            if ($class !== '' && $value instanceof $class) {
                return $value;
            }
        }

        throw TargetUnresolved::unboundParameter($handler, $name);
    }

    /**
     * The handle() parameter a target property fills: its name without the Id, Ids, Key or Keys it ends in
     * (inboxId fills $inbox, memberKeys fills $members).
     */
    private static function parameterName(string $property): string
    {
        $name = (string) preg_replace('/(Ids|Keys)$/', 's', $property);

        return (string) preg_replace('/(Id|Key)$/', '', $name);
    }
}
