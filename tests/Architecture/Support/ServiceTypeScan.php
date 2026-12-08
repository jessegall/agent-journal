<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every class a class named Service names as the type of a property or parameter, or makes a static call on: what
 * ServicesTouchNoRecordsTest reads to find a service that reads records through a resolver.
 *
 * @implements FileScan<array{service: string, line: int, type: string}>
 */
final readonly class ServiceTypeScan implements FileScan
{
    public function key(): string
    {
        return 'service-types-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $found = [];
        $finder = new NodeFinder();

        foreach ($finder->findInstanceOf($file->statements, Class_::class) as $class) {
            $service = $class->namespacedName?->toString() ?? '';

            if (! str_ends_with($service, 'Service')) {
                continue;
            }

            foreach ($finder->find($class->stmts, self::namesAType(...)) as $node) {
                foreach (self::typeNamesOf($node) as $type) {
                    $found[] = ['service' => $service, 'line' => $node->getStartLine(), 'type' => $type];
                }
            }
        }

        return $found;
    }

    private static function namesAType(Node $node): bool
    {
        return $node instanceof Param || $node instanceof Property || $node instanceof StaticCall;
    }

    /**
     * The class names the node names as a type or calls statically on.
     *
     * @return list<string>
     */
    private static function typeNamesOf(Node $node): array
    {
        $types = self::typeNodesOf($node);
        $names = new NodeFinder()->findInstanceOf($types, Name::class);

        return array_values(array_map(static fn (Name $name) => $name->toString(), $names));
    }

    /**
     * The node's type, or the class a static call is made on.
     *
     * @return list<Node>
     */
    private static function typeNodesOf(Node $node): array
    {
        $type = match (true) {
            $node instanceof StaticCall => $node->class,
            $node instanceof Param, $node instanceof Property => $node->type,
            default => null,
        };

        return $type === null ? [] : [$type];
    }
}
