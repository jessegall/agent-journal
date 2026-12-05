<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Access\Contracts\Policy;
use App\Support\Reflection\Reflector;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/** @implements FileScan<array{policy: string, model: string, line: int}> */
final readonly class PolicyModelScan implements FileScan
{
    public function key(): string
    {
        return 'policy-model-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $models = [];

        foreach ($finder->findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName ?? null;

            if ($name === null || ! array_any($class->implements, self::isPolicy(...))) {
                continue;
            }

            $model = $this->modelOf($class);

            if ($model !== null) {
                $models[] = ['policy' => $name->toString(), 'model' => $model, 'line' => $class->getStartLine()];
            }
        }

        return $models;
    }

    private static function isPolicy(Name $interface): bool
    {
        return Reflector::matchesType($interface->toString(), Policy::class);
    }

    private function modelOf(Class_ $class): string|null
    {
        $method = $class->getMethod('model');
        $statement = $method?->stmts[0] ?? null;
        $reference = $statement instanceof Return_ ? $statement->expr : null;

        if ($reference instanceof ClassConstFetch
            && $reference->name instanceof Identifier
            && $reference->name->toLowerString() === 'class'
            && $reference->class instanceof Name) {
            return $reference->class->toString();
        }

        return null;
    }
}
