<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use PhpParser\Node;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\VariadicIdParameter;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Tools\VariadicIds;

/**
 * A method that takes ids as a plain list instead of variadic array|string. Each fault is "line method takes $name as
 * type".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class VariadicIdsValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'variadic-ids:1';
    }

    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::find($file->statements, self::isMethod(...)) as $method) {
            if (! $method instanceof Stmt\ClassMethod && ! $method instanceof Stmt\Function_) {
                continue;
            }

            foreach (VariadicIdParameter::faultsOf($method) as $parameter) {
                $name = VariadicIdParameter::nameOf($parameter);
                $type = VariadicIdParameter::typeOf($parameter);
                $findings[] = "{$parameter->getStartLine()} {$method->name} takes \${$name} as {$type}";
            }
        }

        return $findings;
    }

    private static function isMethod(Node $node): bool
    {
        return $node instanceof Stmt\ClassMethod || $node instanceof Stmt\Function_;
    }

    // ----------[ Tests ]----------

    /**
     * The rule's own tests.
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
                return [new FixtureCase('a plain list and a variadic of only strings are found', ['tests/Deprecated/Fixtures/VariadicIds/Ledger.php'], ['20 plainList takes $ids as array', '28 listOrOne takes $entryIds as array|string', '33 variadicStrings takes $ids as string'])];
            }

            private const string ADVICE = 'Take ids as array|string ...$ids and flatten them with IdList::flatten: '
                .'php tools/refactor variadic-ids --apply [--in=<folders>]';

            public function test_the_tool_leaves_the_fixtures_with_nothing_to_find(): void
            {
                $found = self::findingsAfterTool(new VariadicIds(), VariadicIdsValidator::class, ['tests/Deprecated/Fixtures/VariadicIds']);

                $this->assertSame([], $found);
            }
        };
    }
}
