<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Bus\Attributes\Handles;
use Illuminate\Contracts\Queue\ShouldQueue;
use Override;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Else_;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A command a listener dispatches whose handler does nothing but queue jobs: it yields only queued jobs, changes nothing
 * and returns nothing it made. The listener queues such a job itself, so the command goes; a command a page or a tool
 * dispatches is its way in and stays. Each fault is "path:line<TAB>Handler only queues jobs".
 *
 * @phpstan-type Fact array{
 *     type: 'queue-only'|'listener-dispatch',
 *     command: string,
 *     text: string,
 * }
 *
 * @extends CodeValidator<Fact>
 */
final readonly class QueueOnlyCommandValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'queue-only-commands:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if (str_contains($name, '\\Listeners\\')) {
                foreach (self::commandsCreatedIn($class) as $command) {
                    $facts[] = self::fact('listener-dispatch', $command, '');
                }
            }

            $handle = $class->getMethod('handle');
            $command = self::handledCommandOf($class);

            if ($handle === null || $command === '') {
                continue;
            }

            $queued = self::queuedJobsOf($handle->stmts ?? []);
            $shortName = $class->name?->toString() ?? '';

            if ($queued !== null && $queued > 0) {
                $facts[] = self::fact('queue-only', $command, "{$relative}:{$class->getStartLine()}\t{$shortName} only queues jobs");
            }
        }

        return $facts;
    }

    /**
     * @param  array<string, list<Fact>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $dispatched = [];

        foreach ($all as $fact) {
            if ($fact['type'] === 'listener-dispatch') {
                $dispatched[$fact['command']] = true;
            }
        }

        $faults = [];

        foreach ($all as $fact) {
            if ($fact['type'] === 'queue-only' && isset($dispatched[$fact['command']])) {
                $faults[] = $fact['text'];
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Queue the job from a listener of the event that starts it, and delete the command.';
    }

    /**
     * The command the class handles, by its #[Handles] attribute; empty for a class that handles none.
     */
    private static function handledCommandOf(Class_ $class): string
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $argument = $attribute->args[0]->value ?? null;
                $isHandles = DomainDependencyReader::fullNameOf($attribute->name) === Handles::class;

                if ($isHandles && $argument instanceof ClassConstFetch && $argument->class instanceof Name) {
                    return DomainDependencyReader::fullNameOf($argument->class);
                }
            }
        }

        return '';
    }

    /**
     * The commands the class creates, by their full names.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function commandsCreatedIn(Class_ $class): array
    {
        $commands = [];

        foreach (NodeIndex::findInstanceOf($class, New_::class) as $new) {
            $name = $new->class instanceof Name ? DomainDependencyReader::fullNameOf($new->class) : '';

            if (str_ends_with($name, 'Command')) {
                $commands[] = $name;
            }
        }

        return $commands;
    }

    /**
     * @param  'queue-only'|'listener-dispatch'  $type
     * @param  string  $command
     * @param  string  $text
     * @return Fact
     */
    private static function fact(string $type, string $command, string $text): array
    {
        return [
            'type' => $type,
            'command' => $command,
            'text' => $text,
        ];
    }

    /**
     * How many queued jobs the statements yield when they do nothing else; none when they do other work.
     *
     * @param  array<Stmt>  $statements
     * @return int|null
     */
    private static function queuedJobsOf(array $statements): int|null
    {
        $count = 0;

        foreach ($statements as $statement) {
            $found = self::queuedJobsIn($statement);

            if ($found === null) {
                return null;
            }

            $count += $found;
        }

        return $count;
    }

    /**
     * How many queued jobs one statement yields when it does nothing else; none when it does other work.
     */
    private static function queuedJobsIn(Stmt $statement): int|null
    {
        if ($statement instanceof If_) {
            $branches = [
                $statement->stmts,
                ...array_map(self::statementsOf(...), $statement->elseifs),
                $statement->else === null ? [] : $statement->else->stmts,
            ];

            return self::sumOf($branches);
        }

        if ($statement instanceof Foreach_) {
            return self::queuedJobsOf($statement->stmts);
        }

        if ($statement instanceof Return_) {
            if (self::isPlainReturn($statement)) {
                return 0;
            }

            return null;
        }

        if (! $statement instanceof Expression) {
            return null;
        }

        if ($statement->expr instanceof Yield_) {
            if (self::isQueuedJob($statement->expr)) {
                return 1;
            }

            return null;
        }

        $isPlainAssign = $statement->expr instanceof Assign
            && $statement->expr->var instanceof Variable
            && self::isPlainValue($statement->expr->expr);

        if ($isPlainAssign) {
            return 0;
        }

        return null;
    }

    /**
     * The statements of an elseif branch.
     *
     * @param  ElseIf_|Else_  $branch
     * @return array<Stmt>
     */
    private static function statementsOf(ElseIf_|Else_ $branch): array
    {
        return $branch->stmts;
    }

    /**
     * The queued jobs of every branch together; none when one does other work.
     *
     * @param  array<array<Stmt>>  $branches
     * @return int|null
     */
    private static function sumOf(array $branches): int|null
    {
        $count = 0;

        foreach ($branches as $branch) {
            $found = self::queuedJobsOf($branch);

            if ($found === null) {
                return null;
            }

            $count += $found;
        }

        return $count;
    }

    /**
     * Whether the yield sends a new queued job.
     */
    private static function isQueuedJob(Yield_ $yield): bool
    {
        $isNew = $yield->value instanceof New_ && $yield->value->class instanceof Name;

        if (! $isNew) {
            return false;
        }

        $class = DomainDependencyReader::fullNameOf($yield->value->class);

        return ParsedFile::isLoadable($class) && ParsedFile::matchesType($class, ShouldQueue::class);
    }

    /**
     * Whether the return gives back nothing it made: nothing, a variable, a constant or a property.
     */
    private static function isPlainReturn(Return_ $return): bool
    {
        return $return->expr === null || self::isPlainValue($return->expr);
    }

    /**
     * Whether the value is read without work: a variable, a constant or a property.
     */
    private static function isPlainValue(Expr $value): bool
    {
        return $value instanceof Variable || $value instanceof ConstFetch || $value instanceof PropertyFetch;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a handler a listener reaches that only queues a job is found; one that changes its record, and one '
                            .'no listener dispatches, are kept',
                        [
                            'tests/Fixtures/QueueOnlyCommandValidator',
                        ],
                        [
                            "tests/Fixtures/QueueOnlyCommandValidator/RemindNoteHandler.php:11\tRemindNoteHandler only queues jobs",
                        ],
                    ),
                ];
            }
        };
    }
}
