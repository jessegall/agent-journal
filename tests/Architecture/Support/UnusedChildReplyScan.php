<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Expression;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The child commands a command handler yields as a bare statement, so their reply is never used, in a handler that
 * does not declare Atomic: each with its line, the handler and the command.
 *
 * @extends ArchitectureValidator<array{line: int, handler: string, command: string}>
 */
final readonly class UnusedChildReplyScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'unused-child-reply-1';
    }

    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (! self::isUnmarkedHandler($class)) {
                continue;
            }

            foreach (NodeIndex::findInstanceOf($class->stmts, Expression::class) as $statement) {
                $command = self::yieldedCommandOf($statement);

                if ($command !== null) {
                    $found[] = [
                        'line' => $statement->getStartLine(),
                        'handler' => $class->namespacedName?->toString() ?? '',
                        'command' => $command,
                    ];
                }
            }
        }

        return $found;
    }

    private static function isUnmarkedHandler(Class_ $class): bool
    {
        $implements = array_map(fn (Node\Name $name) => $name->toString(), $class->implements);
        $attrs = array_merge(...array_map(fn (Node\AttributeGroup $group) => $group->attrs, $class->attrGroups));
        $attributes = array_map(
            fn (Node\Attribute $attribute) => $attribute->name->toString(),
            $attrs,
        );

        return in_array(CommandHandler::class, $implements, true) && ! in_array(Atomic::class, $attributes, true);
    }

    /**
     * The command a bare yield statement makes, by its class name; none for any other statement.
     */
    private static function yieldedCommandOf(Expression $statement): string|null
    {
        $yielded = $statement->expr instanceof Yield_ ? $statement->expr->value : null;
        $class = $yielded instanceof New_ && $yielded->class instanceof Node\Name ? $yielded->class->toString() : '';

        return str_ends_with($class, 'Command') ? $class : null;
    }

    // ----------[ Tests ]----------

    /**
     * A command handler yields a child command only when it uses the child's reply or its class declares Atomic:
     * a child whose answer nothing needs runs after the commit instead, as an AfterCommit fact's listener would run it.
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
                return [new FixtureCase('no handler yields a child whose reply it never uses', ['tests/Fixtures/HandlerAnswerType'], [['line' => 14, 'handler' => 'Tests\Fixtures\HandlerAnswerType\UnusedDrawHandler', 'command' => 'Tests\Fixtures\HandlerAnswerType\DrawCardCommand']]), new FixtureCase('only an unused reply of an unmarked handler is found', ['tests/Fixtures/HandlerAnswerType'], [['line' => 14, 'handler' => 'Tests\Fixtures\HandlerAnswerType\UnusedDrawHandler', 'command' => 'Tests\Fixtures\HandlerAnswerType\DrawCardCommand']])];
            }

            private const string HOW_TO_FIX = 'Each of these handlers yields a child and never uses its reply: run it after the commit, or mark the handler Atomic when it must commit with the handler:';

            private const string FIXTURES = 'tests/Fixtures/HandlerAnswerType';

            public function test_no_handler_yields_a_child_whose_reply_it_never_uses(): void
            {
                $this->assertNoResults($this->unusedRepliesIn(['app', 'domain']), self::HOW_TO_FIX);
            }

            public function test_only_an_unused_reply_of_an_unmarked_handler_is_found(): void
            {
                $this->assertSame(
                    [self::FIXTURES.'/UnusedDrawHandler.php:14'],
                    self::locationsOf($this->unusedRepliesIn([self::FIXTURES])),
                );
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function unusedRepliesIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(UnusedChildReplyScan::class, array_map(base_path(...), $folders)) as $path => $yields) {
                    $file = substr($path, strlen(base_path()) + 1);

                    foreach ($yields as $yield) {
                        $found[] = "{$file}:{$yield['line']} {$yield['handler']} yields {$yield['command']}";
                    }
                }

                sort($found);

                return $found;
            }
        };
    }
}
