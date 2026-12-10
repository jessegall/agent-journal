<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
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
 * Finds the command handlers whose handle() answers with a string, declared as its return type or as the last type
 * of the Generator it returns.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class HandlerStringResultScan extends ArchitectureValidator
{
    public const string FAULT = 'handle() answers with a string: return the record it made or resolved';

    private const string GENERATOR_RESULT = '/@return\s+Generator<.*,\s*string>\s*$/m';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'handler-string-answer-1';
    }

    /**
     * @return list<string>
     */
    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $handle = $class->getMethod('handle');
            $name = $class->name?->toString() ?? '';

            if (str_ends_with($name, 'Handler') && $handle instanceof ClassMethod && self::returnsString($handle)) {
                $found[] = self::FAULT;
            }
        }

        return $found;
    }

    private static function returnsString(ClassMethod $handle): bool
    {
        $type = $handle->returnType;

        if ($type instanceof Identifier) {
            return $type->toLowerString() === 'string';
        }

        $comment = $handle->getDocComment()?->getText() ?? '';

        return $type instanceof Name && $type->getLast() === 'Generator' && self::regexMatch(self::GENERATOR_RESULT, $comment) === 1;
    }

    // ----------[ Tests ]----------

    /**
     * A command handler answers with the record it made or resolved, never with that record's id as a string: the bus hands
     * its caller the record's identity. It fails on every place it finds.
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
                return [new FixtureCase('a string result is found and a record result passes', ['tests/Fixtures/HandlerRecordResults'], ['handle() answers with a string: return the record it made or resolved', 'handle() answers with a string: return the record it made or resolved']), new FixtureCase('no handler gives a string result', ['tests/Fixtures/HandlerRecordResults'], ['handle() answers with a string: return the record it made or resolved', 'handle() answers with a string: return the record it made or resolved'])];
            }

            private const string FIXTURES = 'tests/Fixtures/HandlerRecordResults';

            public function test_a_string_result_is_found_and_a_record_result_passes(): void
            {
                $found = array_keys(self::findingsIn([base_path(self::FIXTURES)]));

                $this->assertSame([
                    self::fixtureFinding('StringResultHandler.php'),
                    self::fixtureFinding('YieldedStringResultHandler.php'),
                ], $found);
            }

            public function test_no_handler_gives_a_string_result(): void
            {
                $folders = [app_path(), ...DomainFileReader::domainCode()];

                $this->assertNoResults(self::findingsIn($folders));
            }

            /**
             * @param  list<string>  $folders
             * @return array<string, int>
             */
            private static function findingsIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(HandlerStringResultScan::class, $folders) as $path => $faults) {
                    foreach ($faults as $fault) {
                        $key = self::relativeOf($path).': '.$fault;
                        $found[$key] = ($found[$key] ?? 0) + 1;
                    }
                }

                ksort($found);

                return $found;
            }

            private static function relativeOf(string $path): string
            {
                $root = base_path().'/';

                return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
            }

            private static function fixtureFinding(string $file): string
            {
                return self::FIXTURES."/{$file}: ".HandlerStringResultScan::FAULT;
            }
        };
    }
}
