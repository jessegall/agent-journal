<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Contracts\CommandHandler;
use App\Support\Reflection\Reflector;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Fixtures\HandlerNull\NullGeneratorHandler;
use Tests\Fixtures\HandlerNull\NullReturningHandler;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every handle method that answers null: a return null, or a Generator whose doc comment returns null.
 * HandlerNullResultTest reads it.
 *
 * @extends ArchitectureValidator<array{line: int, class: string}>
 */
final readonly class HandlerNullScan extends ArchitectureValidator
{
    private const string NULL_GENERATOR = '/@return\s+Generator<[^>]*,\s*null\s*>/';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'handler-null-1';
    }

    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $handle = $class->getMethod('handle');

            if ($class->namespacedName === null || ! $handle instanceof ClassMethod || ! self::returnsNullResult($handle)) {
                continue;
            }

            $findings[] = ['line' => $handle->getStartLine(), 'class' => $class->namespacedName->toString()];
        }

        return $findings;
    }

    private static function returnsNullResult(ClassMethod $handle): bool
    {
        $comment = (string) $handle->getDocComment()?->getText();

        if (self::regexMatch(self::NULL_GENERATOR, $comment) === 1) {
            return true;
        }

        $returns = NodeIndex::findInstanceOf($handle->stmts ?? [], Return_::class);

        return array_any($returns, self::returnsNull(...));
    }

    private static function returnsNull(Return_ $return): bool
    {
        return $return->expr instanceof ConstFetch && strtolower($return->expr->name->toString()) === 'null';
    }

    // ----------[ Tests ]----------

    /**
     * A handler answers a value, an option or nothing, never null: no return null in its handle, and no Generator whose
     * answer is null. It fails on every place it finds.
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
                return [new FixtureCase('a null return and a null generator are found and a void one is not', ['tests/Fixtures/HandlerNull'], [['line' => 18, 'class' => 'Tests\Fixtures\HandlerNull\NullGeneratorHandler'], ['line' => 14, 'class' => 'Tests\Fixtures\HandlerNull\NullReturningHandler']]), new FixtureCase('no handler returns null', ['tests/Fixtures/HandlerNull'], [['line' => 18, 'class' => 'Tests\Fixtures\HandlerNull\NullGeneratorHandler'], ['line' => 14, 'class' => 'Tests\Fixtures\HandlerNull\NullReturningHandler']])];
            }

            private const string FIXTURES = 'tests/Fixtures/HandlerNull';

            public function test_a_null_return_and_a_null_generator_are_found_and_a_void_one_is_not(): void
            {
                $this->assertSame([
                    NullGeneratorHandler::class,
                    NullReturningHandler::class,
                ], self::handlersIn([base_path(self::FIXTURES)]));
            }

            public function test_no_handler_returns_null(): void
            {
                $folders = [app_path(), ...DomainFileReader::domainCode()];

                $this->assertNoResults(self::handlersIn($folders));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function handlersIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(HandlerNullScan::class, $folders) as $findings) {
                    foreach ($findings as $finding) {
                        if (Reflector::extendsType($finding['class'], CommandHandler::class)) {
                            $found[] = $finding['class'];
                        }
                    }
                }

                sort($found);

                return $found;
            }
        };
    }
}
