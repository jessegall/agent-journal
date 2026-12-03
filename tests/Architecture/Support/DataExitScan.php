<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;

/**
 * For each class a file declares: whether it is a Spatie Data class, whether it goes to the frontend, the classes its
 * values hold, and the classes the file sends across the process's edge: out to a client, storage, a queue or JSON,
 * or in from a request, an API answer or a stored value.
 *
 * @implements FileScan<array{type: string, base: string|null, isModelView: bool, isTyped: bool, holds: list<string>, sends: list<string>}>
 */
final readonly class DataExitScan implements FileScan
{
    /**
     * The Spatie base classes a value class extends, by full name.
     */
    private const array SPATIE_BASES = [
        'Spatie\\LaravelData\\Data' => 'Data',
        'Spatie\\LaravelData\\Resource' => 'Resource',
        'Spatie\\LaravelData\\Dto' => 'Dto',
    ];

    /**
     * The folders whose classes hand values across the edge: what a method there returns leaves, and what it takes
     * came in.
     */
    private const string EXIT_FOLDER = '#/(Mcp|Controllers|Loaders|Http/Responses|Drivers/Hooks)/#';

    /**
     * The folders whose classes are queued, broadcast or kept: what their constructors take leaves with them.
     */
    private const string CARRIER_FOLDER = '#/(Events|Jobs)/|/States/.*State\.php$#';

    public function key(): string
    {
        return 'data-exits-7';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $results = [];

        foreach ($finder->findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->namespacedName === null) {
                continue;
            }

            $results[] = [
                'type' => $class->namespacedName->toString(),
                'base' => self::SPATIE_BASES[$class->extends?->toString() ?? ''] ?? null,
                'isModelView' => self::isMadeFromModel($class),
                'isTyped' => self::hasAttribute($class->attrGroups, 'TypeScript'),
                'holds' => self::heldTypesOf($class),
                'sends' => self::sentTypesOf($class, $file->path),
            ];
        }

        return $results;
    }

    /**
     * The classes the class's own values hold: its properties' and constructor parameters' types, and the item class
     * a DataCollectionOf names.
     *
     * @return list<string>
     */
    private static function heldTypesOf(Class_ $class): array
    {
        $types = [];

        foreach ($class->getProperties() as $property) {
            if (! self::hasAttribute($property->attrGroups, 'Hidden')) {
                array_push($types, ...self::namesIn($property->type), ...self::collectedIn($property->attrGroups));
            }
        }

        // A hidden parameter is a service the class is given, never a value it holds.
        $constructor = $class->getMethod('__construct');

        foreach ($constructor === null ? [] : $constructor->params as $parameter) {
            if (! self::hasAttribute($parameter->attrGroups, 'Hidden')) {
                array_push($types, ...self::namesIn($parameter->type), ...self::collectedIn($parameter->attrGroups));
            }
        }

        return array_values(array_unique($types));
    }

    /**
     * The classes the class sends out of the process: a model's casts, a handler's answer, what an event or job carries,
     * what an exit folder's methods return or build, and what is encoded as JSON.
     *
     * @return list<string>
     */
    private static function sentTypesOf(Class_ $class, string $path): array
    {
        $finder = new NodeFinder();
        $types = [];
        $casts = $class->getMethod('casts');

        if ($casts !== null) {
            foreach ($finder->findInstanceOf([$casts], ClassConstFetch::class) as $fetch) {
                array_push($types, ...self::namesIn($fetch->class));
            }
        }

        $handle = $class->getMethod('handle');

        if ($handle !== null && str_ends_with($path, 'Handler.php')) {
            array_push($types, ...self::namesIn($handle->returnType));
        }

        if (preg_match(self::CARRIER_FOLDER, $path) === 1) {
            array_push($types, ...self::heldTypesOf($class));
        }

        if (preg_match(self::EXIT_FOLDER, $path) === 1) {
            foreach ($class->getMethods() as $method) {
                if (! $method->isPublic()) {
                    continue;
                }

                array_push($types, ...self::namesIn($method->returnType));

                // A controller's parameters are filled from the request.
                if (str_contains($path, '/Controllers/')) {
                    foreach ($method->params as $parameter) {
                        array_push($types, ...self::namesIn($parameter->type));
                    }
                }
            }
        }

        array_push($types, ...self::hydratedIn($class));

        foreach ($finder->findInstanceOf($class->stmts, FuncCall::class) as $call) {
            if ($call->name instanceof Name && $call->name->getLast() === 'json_encode') {
                array_push($types, ...self::builtIn($call));
            }
        }

        return array_values(array_unique($types));
    }

    /**
     * The classes hydrated from a value that came from outside: from() or collect() given anything but an array
     * literal, such as a request, an API answer or a stored row, and the validating and request factories.
     *
     * @return list<string>
     */
    private static function hydratedIn(Class_ $class): array
    {
        $types = [];

        foreach (new NodeFinder()->findInstanceOf($class->stmts, StaticCall::class) as $call) {
            if (! $call->class instanceof Name || ! $call->name instanceof Node\Identifier || $call->isFirstClassCallable()) {
                continue;
            }

            $method = $call->name->toString();
            $first = $call->getArgs()[0]->value ?? null;
            $isOutside = in_array($method, ['from', 'collect'], true) && $first !== null && ! $first instanceof Node\Expr\Array_;

            if ($isOutside || in_array($method, ['validateAndCreate', 'validate', 'fromRequest'], true)) {
                $types[] = $call->class->toString();
            }
        }

        return $types;
    }

    /**
     * The classes made inside the node with new or a static from() or of().
     *
     * @return list<string>
     */
    private static function builtIn(Node $node): array
    {
        $types = [];

        foreach (new NodeFinder()->find([$node], fn (Node $found) => $found instanceof New_ || $found instanceof StaticCall) as $made) {
            if (($made instanceof New_ || $made instanceof StaticCall) && $made->class instanceof Name) {
                $types[] = $made->class->toString();
            }
        }

        return $types;
    }

    /**
     * The class names a type names, through nullable and union types.
     *
     * @return list<string>
     */
    private static function namesIn(Node|null $type): array
    {
        if ($type === null) {
            return [];
        }

        return array_values(array_map(
            fn (Name $name) => $name->toString(),
            new NodeFinder()->findInstanceOf([$type], Name::class),
        ));
    }

    /**
     * The item classes a DataCollectionOf attribute names.
     *
     * @param  array<Node\AttributeGroup>  $groups
     * @return list<string>
     */
    private static function collectedIn(array $groups): array
    {
        $types = [];

        foreach ($groups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'DataCollectionOf') {
                    array_push($types, ...self::namesIn($attribute->args[0]->value ?? null));
                }
            }
        }

        return $types;
    }

    /**
     * Whether the class stands for a model: one of its static factories, such as fromTask(Task $task), takes a model.
     */
    private static function isMadeFromModel(Class_ $class): bool
    {
        foreach ($class->getMethods() as $method) {
            if (! $method->isStatic()) {
                continue;
            }

            foreach ($method->params as $parameter) {
                if (array_any(self::namesIn($parameter->type), fn (string $type) => str_contains($type, '\\Models\\'))) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array<Node\AttributeGroup>  $groups
     */
    private static function hasAttribute(array $groups, string $name): bool
    {
        foreach ($groups as $group) {
            if (array_any($group->attrs, fn (Attribute $attribute) => $attribute->name->getLast() === $name)) {
                return true;
            }
        }

        return false;
    }
}
