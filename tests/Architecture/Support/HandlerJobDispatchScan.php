<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Bus;
use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/** @implements FileScan<int> */
final readonly class HandlerJobDispatchScan implements FileScan
{
    public function key(): string
    {
        return self::class;
    }

    public function resultsIn(ParsedFile $file): array
    {
        if (! str_contains($file->path, '/Commands/')) {
            return [];
        }

        $finder = new NodeFinder();
        $findings = [];

        foreach ($finder->findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->name === null || ! str_ends_with($class->name->toString(), 'Handler')) {
                continue;
            }

            foreach ($finder->find($class->stmts, self::dispatchesJob(...)) as $node) {
                $findings[] = $node->getStartLine();
            }
        }

        return $findings;
    }

    private static function dispatchesJob(Node $node): bool
    {
        if ($node instanceof Param) {
            return $node->type instanceof Name && $node->type->toString() === Dispatcher::class;
        }

        if (! $node instanceof CallLike || $node->isFirstClassCallable()) {
            return false;
        }

        if ($node instanceof FuncCall) {
            return $node->name instanceof Name && $node->name->getLast() === 'dispatch';
        }

        if ((! $node instanceof MethodCall && ! $node instanceof StaticCall)
            || ! $node->name instanceof Identifier || $node->name->toString() !== 'dispatch') {
            return false;
        }

        if ($node instanceof StaticCall && $node->class instanceof Name && $node->class->toString() === Bus::class) {
            return true;
        }

        $job = $node->getArgs()[0]->value ?? null;

        while ($job instanceof MethodCall) {
            $job = $job->var;
        }

        return $job instanceof New_
            && $job->class instanceof Name
            && Reflector::matchesType($job->class->toString(), ShouldQueue::class);
    }
}
