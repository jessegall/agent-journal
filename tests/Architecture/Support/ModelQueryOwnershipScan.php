<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every static call in a file, with the class it is made on and where it is made, and every static find or lock
 * method a class declares: what ModelQueryOwnershipTest reads to find a query started outside a resolver.
 *
 * @implements FileScan<array{kind: string, line: int, receiver: string, operation: string, location: string}>
 */
final readonly class ModelQueryOwnershipScan implements FileScan
{
    public function key(): string
    {
        return 'model-query-ownership-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $found = [];
        $finder = new NodeFinder();

        foreach ($finder->findInstanceOf($file->statements, StaticCall::class) as $call) {
            if (! $call->class instanceof Name || ! $call->name instanceof Identifier) {
                continue;
            }

            $found[] = [
                'kind' => 'call',
                'line' => $call->getStartLine(),
                'receiver' => self::receiverOf($call->class, $call),
                'operation' => $call->name->toString(),
                'location' => self::locationOf($call),
            ];
        }

        foreach ($finder->findInstanceOf($file->statements, ClassMethod::class) as $method) {
            $name = $method->name->toString();
            $isFinder = str_starts_with($name, 'find') || $name === 'locked';

            if ($method->isStatic() && $isFinder) {
                $found[] = [
                    'kind' => 'declares',
                    'line' => $method->getStartLine(),
                    'receiver' => self::classNameAround($method),
                    'operation' => $name,
                    'location' => self::classNameAround($method).'::'.$name,
                ];
            }
        }

        return $found;
    }

    /**
     * The class a static call is made on, with self, static and parent read as the class around the call.
     */
    private static function receiverOf(Name $class, StaticCall $call): string
    {
        $name = $class->toString();
        $isSelfReference = in_array(strtolower($name), ['self', 'static'], true);

        if ($isSelfReference) {
            return self::classNameAround($call);
        }

        if (strtolower($name) === 'parent') {
            return self::parentNameAround($call);
        }

        return $name;
    }

    /**
     * Where a call is made: the class and method around it, or the file's top level.
     */
    private static function locationOf(Node $node): string
    {
        $method = self::around($node, ClassMethod::class);
        $methodName = $method instanceof ClassMethod ? $method->name->toString() : 'file';

        return self::classNameAround($node).'::'.$methodName;
    }

    private static function classNameAround(Node $node): string
    {
        $class = self::around($node, ClassLike::class);

        return $class instanceof ClassLike ? (string) $class->namespacedName?->toString() : 'file';
    }

    private static function parentNameAround(Node $node): string
    {
        $class = self::around($node, ClassLike::class);

        if ($class instanceof Node\Stmt\Class_ && $class->extends !== null) {
            return $class->extends->toString();
        }

        return 'parent';
    }

    /**
     * @template TNode of Node
     *
     * @param  class-string<TNode>  $type
     * @return TNode|null
     */
    private static function around(Node $node, string $type): Node|null
    {
        $parent = $node->getAttribute('parent');

        $wanted = Reflector::of($type);

        while ($parent instanceof Node && ! $wanted->isInstance($parent)) {
            $parent = $parent->getAttribute('parent');
        }

        return $wanted->isInstance($parent) ? $parent : null;
    }
}
