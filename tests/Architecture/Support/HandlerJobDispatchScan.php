<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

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
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/** @extends ArchitectureValidator<int> */
final readonly class HandlerJobDispatchScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return self::class;
    }

    public function collect(ParsedFile $file): array
    {
        if (! str_contains($file->path, '/Commands/')) {
            return [];
        }

        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->name === null || ! str_ends_with($class->name->toString(), 'Handler')) {
                continue;
            }

            foreach (NodeIndex::find($class->stmts, self::dispatchesJob(...)) as $node) {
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
            && ParsedFile::matchesType($job->class->toString(), ShouldQueue::class);
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a dispatcher and a direct job dispatch are found', ['tests/Fixtures/HandlerJobs/Commands/StopSessionHandler.php'], [13, 17])];
            }
        };
    }
}
