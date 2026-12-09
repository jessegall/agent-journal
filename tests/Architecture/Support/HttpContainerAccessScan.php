<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\App;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * @implements FileScan<string>
 */
final class HttpContainerAccessScan implements FileScan
{
    public function key(): string
    {
        return 'http-container-access';
    }

    public function resultsIn(ParsedFile $file): array
    {
        if (str_contains($file->path, '/Providers/') || str_ends_with($file->path, '/app/Http/Attributes/DataResolver.php')) {
            return [];
        }

        $calls = array_values(new NodeFinder()->find($file->statements, self::callsContainer(...)));

        return array_map(fn ($call) => $call->getStartLine()."\tInject the dependency.", $calls);
    }

    private static function callsContainer(mixed $node): bool
    {
        if ($node instanceof FuncCall && $node->name instanceof Name) {
            return in_array($node->name->getLast(), ['app', 'resolve'], true);
        }

        if (! $node instanceof StaticCall || ! $node->class instanceof Name || ! $node->name instanceof Identifier) {
            return false;
        }

        $class = $node->class->toString();
        $method = $node->name->toString();

        return ($class === Container::class && $method === 'getInstance')
            || ($class === App::class && in_array($method, ['make', 'makeWith', 'get', 'resolve', 'call'], true));
    }
}
