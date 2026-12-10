<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The lines of a file that lock rows with a raw clause: lockForUpdate(), sharedLock(), or lock() given SQL such as
 * 'for key share'. A read locks through locked() with a ReadLock instead.
 *
 * @extends ArchitectureValidator<int>
 */
final readonly class RawLockScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'raw-locks-1';
    }

    public function collect(ParsedFile $file): array
    {
        $calls = NodeIndex::find($file->statements, self::isRawLock(...));
        $lines = array_values(array_unique(array_map(self::lineOf(...), $calls)));
        sort($lines);

        return $lines;
    }

    private static function isRawLock(Node $node): bool
    {
        if (! $node instanceof MethodCall || ! $node->name instanceof Identifier || $node->isFirstClassCallable()) {
            return false;
        }

        $name = $node->name->toString();

        if (in_array($name, ['lockForUpdate', 'sharedLock'], true)) {
            return true;
        }

        $first = $node->getArgs()[0]->value ?? null;

        return $name === 'lock' && $first instanceof String_ && str_starts_with(strtolower($first->value), 'for ');
    }

    private static function lineOf(Node $call): int
    {
        return $call->getStartLine();
    }

    // ----------[ Tests ]----------

    /**
     * A read locks its records only through the builder's locked() with a ReadLock: no code outside the builder writes a
     * lock clause of its own.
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
                return [new FixtureCase('a raw lock clause is found and a cache lock is not', ['tests/Fixtures/RawLocks'], [16, 17])];
            }

            private const string BUILDER_FOLDER = 'app/Models/Support/';

            public function test_a_raw_lock_clause_is_found_and_a_cache_lock_is_not(): void
            {
                $found = ArchitectureTester::findingsInFolders(RawLockScan::class, [base_path('tests/Fixtures/RawLocks')]);

                $this->assertSame([16, 17], array_values($found)[0]);
            }

            public function test_no_code_outside_the_builder_locks_with_a_raw_clause(): void
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(RawLockScan::class, [app_path(), ...DomainFileReader::domainCode()]) as $path => $lines) {
                    $relative = self::relativeOf($path);

                    if (! str_starts_with($relative, self::BUILDER_FOLDER)) {
                        array_push($found, ...array_map(fn (int $line) => "{$relative}:{$line}", $lines));
                    }
                }

                $this->assertNoResults($found, 'Lock through locked() with a ReadLock.');
            }

            private static function relativeOf(string $path): string
            {
                $root = base_path().'/';

                return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
            }
        };
    }
}
