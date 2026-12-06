<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a model that names a resolver: a model reads no records through one, its reads are makers on its resolver.
 *
 * @implements FileScan<string>
 */
final readonly class ModelResolverUseScan implements FileScan
{
    public function key(): string
    {
        return 'model-resolver-use-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        if (! str_contains($file->path, '/Models/') || ! str_contains($file->code, 'Resolver')) {
            return [];
        }

        $findings = [];

        foreach (new NodeFinder()->find($file->statements, self::namesAResolver(...)) as $name) {
            $findings[] = "{$file->path}:{$name->getStartLine()} names a resolver";
        }

        return array_values(array_unique($findings));
    }

    private static function namesAResolver(Node $node): bool
    {
        return $node instanceof Name && str_ends_with($node->toString(), 'Resolver');
    }
}
