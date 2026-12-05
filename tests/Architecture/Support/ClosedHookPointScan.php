<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * An abstract method of an abstract class that returns one of the project's enums: each subclass must say what it is
 * by picking from a closed list, at the very point meant to be extended.
 *
 * @implements FileScan<array{line: int, fault: string}>
 */
final readonly class ClosedHookPointScan implements FileScan
{
    public function key(): string
    {
        return 'closed-hook-points-2';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $results = [];

        foreach ($finder->findInstanceOf($file->statements, ClassMethod::class) as $method) {
            if (! self::isHookPoint($method)) {
                continue;
            }

            foreach ($finder->find(array_filter([$method->returnType]), self::isEnum(...)) as $type) {
                $results[] = ['line' => $type->getStartLine(), 'fault' => 'an abstract method returns an enum, a closed list: let each subclass say it itself'];
            }
        }

        return $results;
    }

    /**
     * Whether the method is one a subclass fills in.
     */
    private static function isHookPoint(ClassMethod $method): bool
    {
        return $method->getAttribute('parent') instanceof Class_ && $method->isAbstract();
    }

    private static function isEnum(Node $node): bool
    {
        return $node instanceof Node\Name\FullyQualified && str_contains($node->toString(), '\\Enums\\');
    }
}
