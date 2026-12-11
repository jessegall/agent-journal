<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A domain store's public method that gives back a query builder, a list query or a relation, which would let its
 * callers add conditions of their own (owner 72334). Each fault is "line<TAB>Store::method".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class StoreQueryValidator extends ArchitectureValidator
{
    /**
     * The end of a class name that makes a class a domain's store.
     */
    private const string STORE_CLASS = '/Store$/';

    /**
     * The return types that hand out a query: a builder or a relation.
     */
    private const string QUERY_TYPE = '/^(Builder|ModelQuery|ListQuery|Relation|(Has|Belongs|Morph)[A-Za-z]*)$/';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'store-query:1';
    }

    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $className = $class->name === null ? '' : $class->name->toString();

            if (self::regexMatch(self::STORE_CLASS, $className) !== 1) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                if (self::returnsQuery($method)) {
                    $faults[] = "{$method->getStartLine()}\t{$className}::{$method->name->toString()}";
                }
            }
        }

        return $faults;
    }

    public function message(): string
    {
        return 'A store gives back records, Options and values, never a query, a list query included: return a read that '
            .'gets the records.';
    }

    /**
     * Whether the method is public and gives back a builder or a relation.
     */
    private static function returnsQuery(ClassMethod $method): bool
    {
        $returnType = $method->returnType;
        $isQuery = $returnType instanceof Name && self::regexMatch(self::QUERY_TYPE, $returnType->getLast()) === 1;

        return $method->isPublic() && $isQuery;
    }

    // ----------[ Tests ]----------

    /**
     * No domain store hands out a query builder or a relation.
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
                return [
                    new FixtureCase(
                        'a store method giving back a builder, a list query or a relation is found, and a private one is not',
                        ['tests/Fixtures/StoreQueries'],
                        ["17\tShelfStore::bookQuery", "22\tShelfStore::labels", "27\tShelfStore::listQuery"],
                    ),
                ];
            }
        };
    }
}
