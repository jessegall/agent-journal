<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The JSON a model or an Eloquent cast writes or reads by hand, which belongs to a Laravel Data cast instead. A method
 * marked #[DecodesAnyJson] is left to JsonIntoDataTest's list, JSON handed straight to hash() is a digest, and a
 * domain's tests are left out. Each fault is "line<TAB>fault".
 *
 * @extends CodeValidator<string>
 */
final readonly class ColumnJsonValidator extends CodeValidator
{
    /**
     * The contract of a class that casts a column.
     */
    private const string CAST_CONTRACT = 'CastsAttributes';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'column-json:1';
    }

    /**
     * Every folder of the domains.
     *
     * @return list<string>
     */
    #[Override]
    public function alsoReads(): array
    {
        return [base_path('domain')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (self::regexMatch('#(^|/)domain/(?:Core/)?[^/]+/tests/#', $file->path) === 1) {
            return [];
        }

        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (self::keepsColumns($class)) {
                array_push($faults, ...self::faultsOf($class));
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Cast each JSON column to its Data class and let Laravel Data read and write it.';
    }

    /**
     * @param  Class_  $class
     * @return list<string>
     */
    private static function faultsOf(Class_ $class): array
    {
        $faults = [];

        foreach ($class->getMethods() as $method) {
            if (self::decodesAnyJson($method)) {
                continue;
            }

            $digests = self::digestedJson($method);

            foreach (NodeIndex::find([$method], self::isJsonCall(...)) as $call) {
                if (! in_array($call, $digests, true)) {
                    $faults[] = "{$call->getStartLine()}\t{$class->name}::{$method->name} writes or reads "
                        .'JSON by hand: cast the column to its Data class and let Laravel Data do it';
                }
            }
        }

        return $faults;
    }

    /**
     * Whether the class is a model or implements an Eloquent cast.
     */
    private static function keepsColumns(Class_ $class): bool
    {
        $contracts = array_map(static fn (Node\Name $name) => $name->getLast(), $class->implements);

        return ModelClassReader::isModel($class) || in_array(self::CAST_CONTRACT, $contracts, true);
    }

    /**
     * @param  ClassMethod  $method
     * @return bool
     */
    private static function decodesAnyJson(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'DecodesAnyJson') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The JSON calls of the method that only make a digest: handed to hash(), straight or through a local variable.
     *
     * @param  ClassMethod  $method
     * @return list<Node>
     */
    private static function digestedJson(ClassMethod $method): array
    {
        $digests = [];
        $hashedNames = [];

        foreach (array_filter(NodeIndex::findInstanceOf([$method], FuncCall::class), self::isHashCall(...)) as $hash) {
            foreach ($hash->getArgs() as $argument) {
                if (self::isJsonCall($argument->value)) {
                    $digests[] = $argument->value;
                }

                if ($argument->value instanceof Variable && is_string($argument->value->name)) {
                    $hashedNames[] = $argument->value->name;
                }
            }
        }

        foreach (NodeIndex::findInstanceOf([$method], Assign::class) as $assign) {
            $isHashedLocal = $assign->var instanceof Variable && in_array($assign->var->name, $hashedNames, true);

            if ($isHashedLocal && self::isJsonCall($assign->expr)) {
                $digests[] = $assign->expr;
            }
        }

        return $digests;
    }

    /**
     * Whether the node calls hash().
     */
    private static function isHashCall(Node $node): bool
    {
        return $node instanceof FuncCall && $node->name instanceof Node\Name && $node->name->getLast() === 'hash';
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isJsonCall(Node $node): bool
    {
        return $node instanceof FuncCall && $node->name instanceof Node\Name
            && in_array($node->name->getLast(), ['json_encode', 'json_decode'], true);
    }

    // ----------[ Tests ]----------

    /**
     * A model or an Eloquent cast never writes or reads a column's JSON by hand: a column holding an object or a list of
     * them is cast to its Laravel Data class, and Laravel Data reads and writes it.
     * ColumnJsonValidator lists every other.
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
                    new FixtureCase('no model or cast writes a column as json by hand', ['tests/Fixtures/ColumnJson'], [
                        '22	Receipt::keep writes or reads JSON by hand: cast the column to its Data class and let Laravel Data do it',
                        '23	ReceiptLinesCast::get writes or reads JSON by hand: cast the column to its Data class and let Laravel Data do it',
                    ]),
                    new FixtureCase('hand json is listed and digests and plain classes are not', ['tests/Fixtures/ColumnJson'], [
                        '22	Receipt::keep writes or reads JSON by hand: cast the column to its Data class and let Laravel Data do it',
                        '23	ReceiptLinesCast::get writes or reads JSON by hand: cast the column to its Data class and let Laravel Data do it',
                    ]),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = 'Cast the column to its Data class instead of encoding it by hand: ';

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/ColumnJson';

            public function test_no_model_or_cast_writes_a_column_as_json_by_hand(): void
            {
                $output = $this->validateOutput('app', 'domain');

                $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
            }

            public function test_hand_json_is_listed_and_digests_and_plain_classes_are_not(): void
            {
                preg_match_all('#ColumnJson/(\w+)\.php:(\d+)\t#', $this->validateOutput(self::FIXTURE), $found, PREG_SET_ORDER);

                $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);

                $this->assertSame(
                    ['Receipt:22', 'ReceiptLinesCast:23'],
                    $actual,
                );
            }

            /**
             * @param  string  ...$paths
             * @return string
             */
            private function validateOutput(string ...$paths): string
            {
                return self::validatorFaults(ColumnJsonValidator::class, ...$paths);
            }
        };
    }
}
