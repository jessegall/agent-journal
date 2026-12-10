<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The result type faults of a file's commands and handlers: a command that declares no result type in its extends
 * tag, a declared result that holds null beside a value, and a handler whose handle() may return null instead of an
 * Option.
 *
 * @extends ArchitectureValidator<array{line: int, fault: string}>
 */
final readonly class CommandResultTypeScan extends ArchitectureValidator
{
    public const string UNDECLARED = 'declares no result type: add @extends <Base>Command<TResult>';

    public const string NULLABLE_RESULT = 'declares a result that holds null: declare the value and return an Option';

    public const string NULLABLE_HANDLER = 'handle() may return null: return an Option of the value';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'command-result-types-1';
    }

    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            array_push($found, ...self::faultsOf($class));
        }

        return $found;
    }

    /**
     * @return list<array{line: int, fault: string}>
     */
    private static function faultsOf(Class_ $class): array
    {
        $name = $class->name?->toString() ?? '';

        if (str_ends_with($name, 'Handler')) {
            return self::handlerFaults($class);
        }

        if (! str_ends_with($name, 'Command') || $class->isAbstract() || ! self::isBusCommand($class)) {
            return [];
        }

        $comment = $class->getDocComment()?->getText() ?? '';

        if (self::regexMatch('/@extends\s+\w*Command<(.+)>/', $comment, $tag) !== 1) {
            return [['line' => $class->getStartLine(), 'fault' => self::UNDECLARED]];
        }

        $types = array_map(trim(...), explode('|', $tag[1]));
        $holdsNull = count($types) > 1 && in_array('null', $types, true);

        return $holdsNull ? [['line' => $class->getStartLine(), 'fault' => self::NULLABLE_RESULT]] : [];
    }

    /**
     * @return list<array{line: int, fault: string}>
     */
    private static function handlerFaults(Class_ $class): array
    {
        $handle = $class->getMethod('handle');

        if (! $handle instanceof ClassMethod || ! self::canReturnNull($handle->returnType)) {
            return [];
        }

        return [['line' => $handle->getStartLine(), 'fault' => self::NULLABLE_HANDLER]];
    }

    private static function canReturnNull(Node|null $type = null): bool
    {
        if ($type instanceof Node\NullableType) {
            return true;
        }

        if (! $type instanceof Node\UnionType) {
            return false;
        }

        return array_any($type->types, self::isNull(...));
    }

    private static function isNull(Node $type): bool
    {
        return $type instanceof Node\Identifier && $type->toLowerString() === 'null';
    }

    /**
     * A class that extends Command or a domain's base command, never a console command.
     */
    private static function isBusCommand(Class_ $class): bool
    {
        $parent = $class->extends?->toString() ?? '';

        return str_ends_with($parent, 'Command') && ! str_starts_with($parent, 'Illuminate\\');
    }

    // ----------[ Tests ]----------

    /**
     * Every command declares its result type in @extends <Base>Command<TResult>, and no command or handler result holds
     * null: a result that can be missing is an Option of the value, so every caller of the bus handles its absence.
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
                return [new FixtureCase('an undeclared result a nullable result and a nullable handler are found', ['tests/Fixtures/CommandResultTypes'], [['line' => 14, 'fault' => 'declares a result that holds null: declare the value and return an Option'], ['line' => 12, 'fault' => 'handle() may return null: return an Option of the value'], ['line' => 9, 'fault' => 'declares no result type: add @extends <Base>Command<TResult>']]), new FixtureCase('every command declares a result that holds no null', ['tests/Fixtures/CommandResultTypes'], [['line' => 14, 'fault' => 'declares a result that holds null: declare the value and return an Option'], ['line' => 12, 'fault' => 'handle() may return null: return an Option of the value'], ['line' => 9, 'fault' => 'declares no result type: add @extends <Base>Command<TResult>']])];
            }

            private const string FIXTURES = 'tests/Fixtures/CommandResultTypes';

            public function test_an_undeclared_result_a_nullable_result_and_a_nullable_handler_are_found(): void
            {
                $found = self::faultsIn([base_path(self::FIXTURES)]);

                $this->assertSame([
                    self::finding('Commands/Find/FindNoteCommand.php', 14, CommandResultTypeScan::NULLABLE_RESULT),
                    self::finding('Commands/Find/FindNoteHandler.php', 12, CommandResultTypeScan::NULLABLE_HANDLER),
                    self::finding('Commands/Lose/LoseNoteCommand.php', 9, CommandResultTypeScan::UNDECLARED),
                ], $found);
            }

            public function test_every_command_declares_a_result_that_holds_no_null(): void
            {
                $this->assertNoResults(self::faultsIn([app_path(), ...DomainFileReader::domainCode()]));
            }

            private static function finding(string $file, int $line, string $fault): string
            {
                return sprintf('%s/%s:%d %s', self::FIXTURES, $file, $line, $fault);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function faultsIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(CommandResultTypeScan::class, $folders) as $path => $faults) {
                    $relative = ltrim(str_replace(base_path(), '', $path), '/');

                    foreach ($faults as $fault) {
                        $found[] = "{$relative}:{$fault['line']} {$fault['fault']}";
                    }
                }

                sort($found);

                return $found;
            }
        };
    }
}
