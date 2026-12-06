<?php

declare(strict_types=1);

namespace Tests\Architecture\Support\EntryPoints;

use App\Drivers\Hooks\Enums\HookEvent;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Identifier;
use PhpParser\Node\MatchArm;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/** @implements FileScan<string> */
final readonly class HookCasesScan implements FileScan
{
    public function key(): string
    {
        return self::class;
    }

    /** @return list<string> */
    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $reader = $finder->findFirst(
            $file->statements,
            fn ($node) => $node instanceof ClassMethod && $node->name->toString() === 'callFor',
        );

        if (! $reader instanceof ClassMethod) {
            return [];
        }

        $events = [];

        foreach ($finder->findInstanceOf($reader, MatchArm::class) as $arm) {
            if ($arm->body instanceof Throw_) {
                continue;
            }

            foreach ($arm->conds ?? [] as $condition) {
                if ($condition instanceof ClassConstFetch
                    && $condition->class instanceof Name
                    && $condition->class->toString() === HookEvent::class
                    && $condition->name instanceof Identifier) {
                    $events[] = $condition->name->toString();
                }
            }
        }

        return array_values(array_unique($events));
    }
}
