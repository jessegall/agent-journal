<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a method that takes ids as a plain list instead of variadic array|string.
 *
 * @implements FileScan<string>
 */
final readonly class VariadicIdsScan implements FileScan
{
    public function key(): string
    {
        return 'variadic-ids-2';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $findings = [];

        foreach ($finder->find($file->statements, self::isMethod(...)) as $method) {
            if (! $method instanceof Stmt\ClassMethod && ! $method instanceof Stmt\Function_) {
                continue;
            }

            foreach (VariadicIdParameter::faultsOf($method) as $parameter) {
                $name = VariadicIdParameter::nameOf($parameter);
                $type = VariadicIdParameter::typeOf($parameter);
                $findings[] = "{$parameter->getStartLine()} {$method->name} takes \${$name} as {$type}";
            }
        }

        return $findings;
    }

    private static function isMethod(Node $node): bool
    {
        return $node instanceof Stmt\ClassMethod || $node instanceof Stmt\Function_;
    }
}
