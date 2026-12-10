<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Do_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\For_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\While_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Fixtures\ResolverUse\LoopReadHandler;
use Tests\Fixtures\ResolverUse\UnconsumedReadHandler;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every read through a resolver that goes wrong: a resolve() whose result is thrown away, and a read a static
 * resolver call starts inside a loop, one query for each pass. ResolverUseTest reads it.
 *
 * @extends ArchitectureValidator<array{line: int, class: string, shape: string}>
 */
final readonly class ResolverUseScan extends ArchitectureValidator
{
    public const string UNCONSUMED = 'unconsumed-resolve';

    public const string READ_IN_LOOP = 'read-in-loop';

    private const array READS = ['resolve', 'exists'];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'resolver-use-2';
    }

    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            if ($class->namespacedName === null) {
                continue;
            }

            $name = $class->namespacedName->toString();
            $findings = [...$findings, ...self::unconsumedIn($class, $name), ...self::loopReadsIn($class, $name)];
        }

        return $findings;
    }

    /**
     * @return list<array{line: int, class: string, shape: string}>
     */
    private static function unconsumedIn(ClassLike $class, string $name): array
    {
        $statements = NodeIndex::findInstanceOf($class->stmts, Expression::class);
        $discarded = array_filter($statements, static fn (Expression $statement) => self::isRead($statement->expr, ['resolve']));

        return array_values(array_map(static fn (Expression $statement) => self::findingAt($statement, $name, self::UNCONSUMED), $discarded));
    }

    /**
     * @return list<array{line: int, class: string, shape: string}>
     */
    private static function loopReadsIn(ClassLike $class, string $name): array
    {
        $findings = [];

        foreach (NodeIndex::find($class->stmts, self::isLoop(...)) as $loop) {
            foreach (NodeIndex::find(self::passesOf($loop), self::isStaticResolverRead(...)) as $read) {
                $findings[] = self::findingAt($read, $name, self::READ_IN_LOOP);
            }
        }

        return $findings;
    }

    /**
     * What a loop runs on each pass: a foreach's subject is read once, before the first pass.
     *
     * @return array<Node>
     */
    private static function passesOf(Node $loop): array
    {
        if ($loop instanceof Foreach_) {
            return $loop->stmts;
        }

        return [$loop];
    }

    private static function isLoop(Node $node): bool
    {
        return $node instanceof Foreach_ || $node instanceof For_ || $node instanceof While_ || $node instanceof Do_;
    }

    /**
     * Whether the node reads records through a chain that starts at a static call on a resolver class.
     */
    private static function isStaticResolverRead(Node $node): bool
    {
        if (! $node instanceof Expr || ! self::isRead($node, self::READS)) {
            return false;
        }

        $root = $node;

        while ($root instanceof MethodCall) {
            $root = $root->var;
        }

        return $root instanceof StaticCall && $root->class instanceof Name && str_ends_with($root->class->toString(), 'Resolver');
    }

    /**
     * @param  list<string>  $reads
     */
    private static function isRead(Expr $expression, array $reads): bool
    {
        return $expression instanceof MethodCall
            && $expression->name instanceof Identifier
            && in_array($expression->name->toString(), $reads, true)
            && $expression->args === [];
    }

    /**
     * @return array{line: int, class: string, shape: string}
     */
    private static function findingAt(Node $node, string $class, string $shape): array
    {
        return ['line' => $node->getStartLine(), 'class' => $class, 'shape' => $shape];
    }

    // ----------[ Tests ]----------

    /**
     * A resolver's record is used where it is read: no resolve() whose result is thrown away, and no static resolver read
     * inside a loop, which runs a query on every pass. It fails on every place it finds.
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
                return [new FixtureCase('a thrown away resolve and a read in a loop are found and a used read is not', ['tests/Fixtures/ResolverUse'], [['line' => 24, 'class' => 'Tests\Fixtures\ResolverUse\LoopReadHandler', 'shape' => 'read-in-loop'], ['line' => 18, 'class' => 'Tests\Fixtures\ResolverUse\UnconsumedReadHandler', 'shape' => 'unconsumed-resolve']]), new FixtureCase('no resolver read goes wrong', ['tests/Fixtures/ResolverUse'], [['line' => 24, 'class' => 'Tests\Fixtures\ResolverUse\LoopReadHandler', 'shape' => 'read-in-loop'], ['line' => 18, 'class' => 'Tests\Fixtures\ResolverUse\UnconsumedReadHandler', 'shape' => 'unconsumed-resolve']])];
            }

            private const string FIXTURES = 'tests/Fixtures/ResolverUse';

            public function test_a_thrown_away_resolve_and_a_read_in_a_loop_are_found_and_a_used_read_is_not(): void
            {
                $this->assertSame([
                    self::entryOf(LoopReadHandler::class, ResolverUseScan::READ_IN_LOOP),
                    self::entryOf(UnconsumedReadHandler::class, ResolverUseScan::UNCONSUMED),
                ], self::findingsIn([base_path(self::FIXTURES)]));
            }

            public function test_no_resolver_read_goes_wrong(): void
            {
                $folders = [app_path(), ...DomainFileReader::domainCode()];

                $this->assertNoResults(self::findingsIn($folders));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function findingsIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(ResolverUseScan::class, $folders) as $findings) {
                    foreach ($findings as $finding) {
                        $found[] = self::entryOf($finding['class'], $finding['shape']);
                    }
                }

                sort($found);

                return $found;
            }

            /**
             * How a finding is listed: its class and its shape.
             */
            private static function entryOf(string $class, string $shape): string
            {
                return "{$class}: {$shape}";
            }
        };
    }
}
