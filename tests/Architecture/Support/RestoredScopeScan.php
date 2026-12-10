<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The places that set a scope on another object and undo it by hand: a statement calls a method on an object, and the
 * finally of the try right after it calls that same object again, such as $actors->set(...) then $actors->clear().
 * The object's own within(value, work) is where that belongs; work on the method's own $this is its holder's own.
 *
 * @extends ArchitectureValidator<array{line: int, receiver: string}>
 */
final readonly class RestoredScopeScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'restored-scope-1';
    }

    public function collect(ParsedFile $file): array
    {
        $printer = new Standard();
        $found = [];

        foreach (NodeIndex::find($file->statements, fn (Node $node) => self::holdsStatements($node)) as $holder) {
            $statements = $holder instanceof Stmt\TryCatch ? $holder->stmts : ($holder->stmts ?? []);

            foreach ($statements as $index => $statement) {
                if (! $statement instanceof Stmt\TryCatch || $statement->finally === null) {
                    continue;
                }

                $undone = self::receiversIn($statement->finally->stmts, $printer);
                $set = self::receiversIn(array_slice($statements, 0, $index), $printer);

                foreach (array_intersect($undone, $set) as $receiver) {
                    $found[] = ['line' => $statement->getStartLine(), 'receiver' => $receiver];
                }
            }
        }

        return $found;
    }

    private static function holdsStatements(Node $node): bool
    {
        return $node instanceof Stmt\ClassMethod || $node instanceof Stmt\Function_ || $node instanceof Expr\Closure
            || $node instanceof Stmt\If_ || $node instanceof Stmt\Else_ || $node instanceof Stmt\ElseIf_
            || $node instanceof Stmt\Foreach_ || $node instanceof Stmt\For_ || $node instanceof Stmt\While_
            || $node instanceof Stmt\TryCatch || $node instanceof Stmt\Case_;
    }

    /**
     * The objects, other than $this, that the statements call a method on directly, each written as the code writes it.
     *
     * @param  array<Node>  $statements
     * @return list<string>
     */
    private static function receiversIn(array $statements, Standard $printer): array
    {
        $receivers = [];

        foreach ($statements as $statement) {
            if (! $statement instanceof Stmt\Expression) {
                continue;
            }

            $call = $statement->expr instanceof Expr\Assign ? $statement->expr->expr : $statement->expr;

            if ($call instanceof Expr\MethodCall && ! self::isThis($call->var)) {
                $receivers[] = $printer->prettyPrintExpr($call->var);
            }
        }

        return array_values(array_unique($receivers));
    }

    private static function isThis(Expr $receiver): bool
    {
        return $receiver instanceof Expr\Variable && $receiver->name === 'this';
    }

    // ----------[ Tests ]----------

    /**
     * A scope set on another object is undone by that object: no method sets a value on a holder, runs work and restores
     * the holder in a finally itself; the holder's within(value, work) does it (user 34048, 34052).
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
                return [new FixtureCase('a holder set and restored by hand is found', ['tests/Deprecated/Fixtures/Scopes/RestoresByHand.php', 'tests/Deprecated/Fixtures/Scopes'], [['line' => 25, 'receiver' => '$this->validator->actors']])];
            }

            private const string HOW_TO_FIX = 'Give the holder within(value, work) and call it instead of setting and restoring it:';

            /**
             * The holders whose within() is where the scope is set and restored, each with what it owns.
             */
            private const array OWNERS = [
                'app/Deprecated/Support/ContainerScope.php' => 'the container\'s instances and bindings for one piece of work',
                'app/Deprecated/Bus/AdvisoryLock.php' => 'the session\'s lock wait limit while it waits for a session lock',
            ];

            public function test_no_code_sets_and_restores_a_holder_by_hand(): void
            {
                $folders = ['app', ...array_map(
                    fn (string $folder) => substr($folder, strlen(base_path()) + 1),
                    DomainFileReader::domainCode(),
                )];

                $this->assertNoResults($this->restoredIn($folders), self::HOW_TO_FIX);
            }

            public function test_a_holder_set_and_restored_by_hand_is_found(): void
            {
                $this->assertSame(
                    ['tests/Deprecated/Fixtures/Scopes/RestoresByHand.php:25'],
                    self::locationsOf($this->restoredIn(['tests/Deprecated/Fixtures/Scopes'])),
                );
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function restoredIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(RestoredScopeScan::class, array_map(base_path(...), $folders)) as $path => $locations) {
                    $file = substr($path, strlen(base_path()) + 1);

                    if (array_key_exists($file, self::OWNERS)) {
                        continue;
                    }

                    foreach ($locations as $location) {
                        $found[] = substr($path, strlen(base_path()) + 1).":{$location['line']} restores {$location['receiver']}";
                    }
                }

                sort($found);

                return $found;
            }
        };
    }
}
