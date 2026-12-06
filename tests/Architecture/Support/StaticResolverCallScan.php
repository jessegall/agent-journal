<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\ModelResolver;
use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a command handler that calls a subject resolver's maker statically: it takes the resolver through its
 * constructor with #[Resolver] instead, and calls the maker on that.
 *
 * @implements FileScan<string>
 */
final readonly class StaticResolverCallScan implements FileScan
{
    public function key(): string
    {
        return 'static-resolver-call-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        if (! str_contains($file->path, '/Commands/') || ! str_ends_with($file->path, 'Handler.php')) {
            return [];
        }

        $findings = [];

        foreach (new NodeFinder()->find($file->statements, self::callsASubjectResolver(...)) as $call) {
            $findings[] = "{$file->path}:{$call->getStartLine()} calls a subject resolver statically";
        }

        return $findings;
    }

    private static function callsASubjectResolver(Node $node): bool
    {
        if (! $node instanceof StaticCall || ! $node->class instanceof Name) {
            return false;
        }

        $class = $node->class->toString();

        return Reflector::isExistingClass($class) && Reflector::extendsType($class, ModelResolver::class);
    }
}
