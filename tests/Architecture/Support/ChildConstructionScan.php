<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * What a file says about who makes which record: "declares:Class" for each class it declares and "call:Class::name"
 * for each static call it makes to a named class.
 *
 * @implements FileScan<string>
 */
final readonly class ChildConstructionScan implements FileScan
{
    public function key(): string
    {
        return 'child-constructions-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $facts = [];

        foreach ($finder->findInstanceOf($file->statements, Class_::class) as $class) {
            $facts[] = 'declares:'.($class->namespacedName?->toString() ?? '');
        }

        foreach ($finder->findInstanceOf($file->statements, StaticCall::class) as $call) {
            array_push($facts, ...self::callFactsOf($call));
        }

        sort($facts);

        return array_values(array_unique($facts));
    }

    /**
     * @return list<string>
     */
    private static function callFactsOf(StaticCall $call): array
    {
        if (! $call->class instanceof Name || ! $call->name instanceof Identifier || $call->class->isSpecialClassName()) {
            return [];
        }

        return ['call:'.$call->class->toString().'::'.$call->name->toString()];
    }
}
