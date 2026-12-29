<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Tests;

use App\Engine\Domains\Attributes\RunEvery;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ClockJobCallReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what ClockJobCallValidator finds: handle() called on a job of the clock becomes a call through the container,
 * which runs it while nobody acts. Run as php tools/refactor clock-job-calls [--apply].
 */
final class ClockJobCallWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a call.
     */
    private const array MENTIONS = ['handle'];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->writeContainerCalls(...)];
    }

    /**
     * Rewrites the calls of every file under a tests folder.
     */
    private function writeContainerCalls(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            if (str_contains($file->path, '/tests/')) {
                $this->rewrite($tree, $file);
            }
        }
    }

    /**
     * Rewrites the calls of one file: a call(...) that takes the job's handle gets the pair in its place.
     */
    private function rewrite(CodebaseTree $tree, TreeFile $file): void
    {
        $isClockJob = static fn (string $class): bool => self::isMarked($tree, $class);
        $calls = ClockJobCallReader::callsIn($file->statements, $isClockJob);
        $wrapped = [];

        foreach ($file->findInstances(MethodCall::class, static fn (): bool => true) as $outer) {
            $first = $outer->args[0] ?? null;

            if ($first instanceof Arg && in_array($first->value, $calls, true) && $first->value->isFirstClassCallable()) {
                $file->replace($first->value, self::pairOf($first->value));
                $wrapped[] = $first->value;
            }
        }

        foreach ($calls as $call) {
            if (! in_array($call, $wrapped, true) && self::isGivenByContainer($call)) {
                $file->replace($call, self::containerCallOf($call));
            }
        }
    }

    /**
     * Whether the class is marked as a job of the clock.
     */
    private static function isMarked(CodebaseTree $tree, string $class): bool
    {
        foreach ($tree->classDeclaration($class)?->attrGroups ?? [] as $group) {
            foreach ($group->attrs as $attribute) {
                if (CodebaseTree::resolvedNameOf($attribute->name) === RunEvery::class) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether the container gives handle() the same as the call does; a call that hands it anything else is left.
     */
    private static function isGivenByContainer(MethodCall $call): bool
    {
        if ($call->isFirstClassCallable()) {
            return false;
        }

        foreach ($call->getArgs() as $argument) {
            $value = $argument->value;

            if (! $value instanceof MethodCall || ! $value->name instanceof Identifier || $value->name->toString() !== 'make') {
                return false;
            }
        }

        return true;
    }

    /**
     * The job and its method as the container's call takes them.
     */
    private static function pairOf(MethodCall $call): Array_
    {
        return new Array_([new ArrayItem($call->var), new ArrayItem(new String_('handle'))], [
            'kind' => Array_::KIND_SHORT,
        ]);
    }

    /**
     * $this->app->call([job, 'handle']) for the call.
     */
    private static function containerCallOf(MethodCall $call): Expr
    {
        $app = new PropertyFetch(new Variable('this'), 'app');

        return new MethodCall($app, 'call', [new Arg(self::pairOf($call))]);
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'handle() on a job of the clock becomes a call through the container',
                        new ClockJobCallWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ClockJobCalls/RunsJobs.php',
                            'tests/Fixtures/RefactorTools/ClockJobCalls/Sweeper.php',
                        ],
                    ),
                ];
            }
        };
    }
}
