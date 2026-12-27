<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A test seeds through the domains' APIs and commands, never by writing rows. The fault is a row written directly in a
 * test or its support (an insert, update or delete on a table or the query of a model, forceFill, forceCreate) in a method
 * not marked #[WritesRecords] with the reason no command can make that state. Each finding is "line<TAB>method writes rows".
 *
 * @extends CodeValidator<string>
 */
final readonly class TestRecordWriteValidator extends CodeValidator
{
    private const array QUERY_WRITES = [
        'insert',
        'insertOrIgnore',
        'insertGetId',
        'update',
        'upsert',
        'delete',
        'forceDelete',
    ];

    private const array MODEL_WRITES = ['forceFill', 'forceCreate'];

    private const string MARK = 'WritesRecords';

    private const string ARCHITECTURE_SUITE = '/tests/Architecture/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'test-record-writes:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [base_path('tests'), base_path('domain')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $isTestCode = str_contains($file->path, '/tests/') && ! str_contains($file->path, self::ARCHITECTURE_SUITE);

        if (! $isTestCode) {
            return [];
        }

        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassMethod::class) as $method) {
            if (self::isMarked($method)) {
                continue;
            }

            foreach (NodeIndex::find($method->stmts ?? [], self::writesRecords(...)) as $write) {
                $findings[] = "{$write->getStartLine()}\t{$method->name} writes rows";
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Seed through the domain\'s API or its commands; a state no command can make is written in a helper marked '
            .'#[WritesRecords(\'<why>\')].';
    }

    /**
     * Whether the method carries #[WritesRecords].
     */
    private static function isMarked(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === self::MARK) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether the node writes rows directly: a write on a table or the query of a model, forceFill or forceCreate.
     */
    private static function writesRecords(Node $node): bool
    {
        if ($node instanceof StaticCall && $node->name instanceof Identifier) {
            return $node->name->toString() === 'forceCreate';
        }

        if (! $node instanceof MethodCall || ! $node->name instanceof Identifier) {
            return false;
        }

        $name = $node->name->toString();

        return in_array($name, self::MODEL_WRITES, true)
            || (in_array($name, self::QUERY_WRITES, true) && self::startsQuery($node->var));
    }

    /**
     * Whether the chain of calls starts at DB::table(...) or at the query of a model.
     */
    private static function startsQuery(Node $target): bool
    {
        while ($target instanceof MethodCall) {
            $target = $target->var;
        }

        if (! $target instanceof StaticCall || ! $target->class instanceof Name || ! $target->name instanceof Identifier) {
            return false;
        }

        $start = $target->name->toString();

        return $start === 'query' || ($start === 'table' && $target->class->getLast() === 'DB');
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                    new FixtureCase('a row written by hand is found, one in a marked helper is not', ['tests/Fixtures/TestRowWrites'], [
                        "14\ttest_it_lists writes rows",
                        "20\ttest_it_renames writes rows",
                        "22\ttest_it_renames writes rows",
                        "26\ttest_it_renames writes rows",
                    ]),
                ];
            }
        };
    }
}
