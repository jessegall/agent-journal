<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Closure;
use Illuminate\Contracts\Container\Container;
use ReflectionFunction;

/**
 * A refactor tool: the steps it registers, each changing the shared tree of the whole codebase. The base runs them in
 * order and commits after each, so a step always sees what the steps before it changed; a tool never commits, and never
 * reads, parses or writes a file itself.
 */
abstract class RefactorTool
{
    /**
     * The tool's steps in the order they run: a closure such as a method of the tool, a callable step object, or the
     * class of a reusable step the container builds.
     *
     * @return non-empty-list<(Closure(CodebaseTree): void)|RefactorStep|class-string<RefactorStep>>
     */
    abstract protected function steps(): array;

    final public function run(CodebaseTree $tree, Committer $committer, Container $container): void
    {
        foreach ($this->steps() as $step) {
            $callable = self::callableOf($step, $container);
            $name = self::nameOf($callable);
            $started = microtime(true);
            $callable($tree);
            $committer->commit($tree, $name);
            $seconds = round(microtime(true) - $started, 1);
            fwrite(STDERR, static::class." {$name}: {$seconds} s\n");
        }
    }

    /**
     * @param  (Closure(CodebaseTree): void)|RefactorStep|class-string<RefactorStep>  $step
     * @return (Closure(CodebaseTree): void)|RefactorStep
     */
    private static function callableOf(Closure|RefactorStep|string $step, Container $container): Closure|RefactorStep
    {
        if (is_string($step)) {
            return $container->make($step);
        }

        return $step;
    }

    /**
     * The step's name for a refusal: its method for a closure, its class for a step object.
     */
    private static function nameOf(Closure|RefactorStep $step): string
    {
        if ($step instanceof RefactorStep) {
            return $step::class;
        }

        return new ReflectionFunction($step)->getName();
    }
}
