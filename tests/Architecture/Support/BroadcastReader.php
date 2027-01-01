<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Http\Live\NamedByTheServer;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Return_;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Reads what a PHP file says about the names the server broadcasts: its broadcasting classes, the event groups it
 * declares and the list properties it sends to a page.
 */
final readonly class BroadcastReader
{
    /**
     * The facts of one PHP file, each with its type: a class, a group or a list property.
     *
     * @return list<array<string, mixed>>
     */
    public static function factsOf(ParsedFile $file, string $path): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $declared) {
            $name = $declared->namespacedName?->toString();

            if ($name === null) {
                continue;
            }

            if ($declared instanceof Interface_ && self::extends($declared, BusMessage::class)) {
                $facts[] = ['type' => 'group', 'name' => $declared->name?->toString()];
            }

            if ($declared instanceof Class_) {
                array_push($facts, self::classFact($declared, $name, $path), ...self::listPropertiesOf($declared));
            }
        }

        return $facts;
    }

    private static function extends(Interface_ $declared, string $type): bool
    {
        return array_any($declared->extends, static fn (Name $name): bool => $name->toString() === $type);
    }

    /**
     * What the class says about its broadcast: whether it declares one, its parent and the name it gives.
     *
     * @return array<string, mixed>
     */
    private static function classFact(Class_ $class, string $name, string $path): array
    {
        $method = $class->getMethod('broadcastAs');
        $valueName = $class->getMethod('valueName');

        return [
            'type' => 'class',
            'name' => $name,
            'parent' => $class->extends?->toString(),
            'isBroadcast' => array_any($class->implements, self::isBroadcastContract(...)),
            'isAbstract' => $class->isAbstract(),
            'isNamedByTheServer' => self::isMarked($class),
            'hasName' => $method !== null,
            'names' => $method === null ? [] : self::namesOf($method),
            'valueNames' => $valueName === null ? [] : self::namesOf($valueName),
            'location' => $path.':'.($method ?? $class)->getStartLine(),
        ];
    }

    private static function isBroadcastContract(Name $name): bool
    {
        return in_array($name->toString(), [ShouldBroadcast::class, ShouldBroadcastNow::class], true);
    }

    private static function isMarked(Class_ $class): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === NamedByTheServer::class) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The names the method returns, or none when any of them is made while it runs.
     *
     * @return list<string>
     */
    private static function namesOf(ClassMethod $method): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($method, Return_::class) as $return) {
            if (! $return->expr instanceof String_) {
                return [];
            }

            $names[] = $return->expr->value;
        }

        return $names;
    }

    /**
     * Each property of the class that holds a list, promoted ones included, as "ShortName::property".
     *
     * @return list<array{type: string, name: string}>
     */
    private static function listPropertiesOf(Class_ $class): array
    {
        $properties = [];

        foreach ($class->getMethod('__construct')?->params ?? [] as $parameter) {
            if ($parameter->flags !== 0 && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $properties[] = ['type' => 'property', 'name' => "{$class->name}::{$parameter->var->name}"];
            }
        }

        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $item) {
                $properties[] = ['type' => 'property', 'name' => "{$class->name}::{$item->name}"];
            }
        }

        return $properties;
    }
}
