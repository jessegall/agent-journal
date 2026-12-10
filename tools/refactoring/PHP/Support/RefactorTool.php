<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Closure;
use Illuminate\Contracts\Container\Container;
use ReflectionFunction;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Support\ScanCache\ParsedFile;
use Throwable;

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

    /**
     * The architecture rule this tool fixes, none for a tool no rule asks for; once the steps ran, the base judges it
     * on the files the tool changed and prints what it still finds there.
     *
     * @return class-string<ArchitectureValidator<mixed>>|null
     */
    public function rule(): string|null
    {
        return null;
    }

    /**
     * The tool's own tests, for what its fixtures cannot say; none for a tool without. ArchitectureTest runs them on
     * demand.
     */
    public static function tests(): RefactorToolTestCase|null
    {
        return null;
    }

    final public function run(CodebaseTree $tree, Committer $committer, Container $container): void
    {
        foreach ($this->steps() as $step) {
            $callable = self::callableOf($step, $container);
            $name = self::nameOf($callable);
            $started = microtime(true);

            try {
                $callable($tree);
            } catch (Throwable $failure) {
                if (! $this instanceof SkipsFailures) {
                    throw $failure;
                }

                fwrite(STDERR, static::class." {$name} failed and the next step runs: {$failure->getMessage()}\n");
            }

            $committer->commit($tree, $name, $this instanceof SkipsFailures);
            $seconds = round(microtime(true) - $started, 1);
            fwrite(STDERR, static::class." {$name}: {$seconds} s\n");
        }

        $this->judgeChangedFiles($tree);
    }

    /**
     * Runs the work on each file; for a tool that skips failures a file whose work throws is reported and skipped while
     * every other file goes on, and for any other tool the failure stops the tool before anything is written.
     *
     * @param  iterable<TreeFile>  $files
     * @param  Closure(TreeFile): void  $work
     */
    protected function eachFile(iterable $files, Closure $work): void
    {
        foreach ($files as $file) {
            try {
                $work($file);
            } catch (Throwable $failure) {
                if (! $this instanceof SkipsFailures) {
                    throw $failure;
                }

                fwrite(STDERR, static::class." skipped {$file->path}: {$failure->getMessage()}\n");
            }
        }
    }

    /**
     * Judges the tool's rule on every file it changed, as the file now reads, and prints each finding left.
     */
    private function judgeChangedFiles(CodebaseTree $tree): void
    {
        $rule = $this->rule();

        if ($rule === null) {
            return;
        }

        $validator = new $rule();
        $facts = [];

        foreach ($tree->touchedFiles() as $file) {
            if (! $file->isDeleted()) {
                $facts[$file->path] = $validator->collect(ParsedFile::fromCode($file->path, $file->committedCode()));
            }
        }

        foreach ($validator->validate($facts) as $finding) {
            $line = is_string($finding) ? $finding : json_encode($finding);
            fwrite(STDERR, static::class.' leaves for '.$rule.": {$line}\n");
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
