<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\ClassConst;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The class constants of a file declared without a type, each with its line and name.
 *
 * @implements FileScan<array{line: int, name: string}>
 */
final readonly class UntypedConstantScan implements FileScan
{
    public function key(): string
    {
        return 'untyped-constant-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $found = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, ClassConst::class) as $declaration) {
            if ($declaration->type !== null) {
                continue;
            }

            foreach ($declaration->consts as $constant) {
                $found[] = ['line' => $declaration->getStartLine(), 'name' => $constant->name->toString()];
            }
        }

        return $found;
    }
}
