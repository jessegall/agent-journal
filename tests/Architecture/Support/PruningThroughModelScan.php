<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The classes that prune records beside PruneModels: a retention or expiry class that deletes records, and a console
 * command named for pruning. PruningThroughModelsTest reads it.
 *
 * @implements FileScan<string>
 */
final readonly class PruningThroughModelScan implements FileScan
{
    private const string KEEPING_NAME = '/(Retention|Expiry)$/';

    public function key(): string
    {
        return 'pruning-through-models-1';
    }

    /**
     * @return list<string>
     */
    public function resultsIn(ParsedFile $file): array
    {
        $classes = new NodeFinder()->findInstanceOf($file->statements, Class_::class);
        $pruners = array_filter($classes, self::isPruner(...));

        return array_values(array_map(static fn (Class_ $class) => (string) $class->name, $pruners));
    }

    private static function isPruner(Class_ $class): bool
    {
        $name = (string) $class->name;
        $isKeepingClass = preg_match(self::KEEPING_NAME, $name) === 1 && self::deletes($class);
        $isPruneCommand = str_starts_with($name, 'Prune') && $class->extends?->getLast() === 'Command';

        return $isKeepingClass || $isPruneCommand;
    }

    private static function deletes(Class_ $class): bool
    {
        $calls = new NodeFinder()->findInstanceOf($class->stmts, Expr\MethodCall::class);

        return array_any($calls, self::isDelete(...));
    }

    private static function isDelete(Expr\MethodCall $call): bool
    {
        return $call->name instanceof Node\Identifier && $call->name->toString() === 'delete';
    }
}
