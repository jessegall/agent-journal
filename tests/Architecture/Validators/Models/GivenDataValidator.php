<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\Cast;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\GivenDataReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\GivenDataWriter;

/**
 * A method of a model that does more with a Data than take it: it changes a value by hand, asserts a value by itself, asks
 * whether one was left out, sets every value one by one where fillFromData does it, sets some value on the column of its
 * name by hand, or sets a column before fillFromData, which can then write over it. A value worked out from the Data,
 * such as Status::from($data->status), or set on a column of another name, is no set by hand. Each fault is
 * "line<TAB>what".
 *
 * @extends CodeValidator<string>
 */
final readonly class GivenDataValidator extends CodeValidator
{
    /**
     * The assert.
     */
    private const string ASSERT = 'assert';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'given-data:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/GivenDataReader.php'),
            base_path('tests/Architecture/Support/ModelStepReader.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (GivenDataReader::methodsIn($file->statements) as ['method' => $method, 'variable' => $variable, 'data' => $data]) {
            $faults = [
                ...$faults,
                ...self::faultsOf($method, $variable),
            ];

            $late = GivenDataReader::lateCallIn($method);

            if ($late !== null) {
                $faults[] = "{$late['call']->getStartLine()}\t{$method->name} sets columns before fillFromData";
            }

            if (GivenDataReader::plainSetsOf($method, $variable, $data) !== []) {
                $faults[] = "{$method->getStartLine()}\t{$method->name} sets every value of \${$variable} one by one";

                continue;
            }

            foreach (GivenDataReader::handSetsOf($method, $variable) as ['line' => $line, 'value' => $value]) {
                $faults[] = "{$line}\t{$method->name} sets \${$variable}->{$value} by hand";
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
        return 'Clean a value with a cast on its property of the Data, check it with a validation attribute there, and take '
            .'it with $this->fillFromData($data), before any column is set. Fix it with php tools/refactor given-data --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new GivenDataWriter();
    }

    /**
     * What the method does to single values of the Data.
     *
     * @param  ClassMethod  $method
     * @param  string  $variable
     * @return list<string>
     */
    private static function faultsOf(ClassMethod $method, string $variable): array
    {
        $faults = [];

        foreach (NodeIndex::find([$method], static fn (Node $node): bool => true) as $node) {
            $tested = GivenDataReader::valueTestedOptional($node, $variable);

            if ($tested !== null) {
                $faults[] = "{$node->getStartLine()}\tasks whether \${$variable}->{$tested} was left out";
            }

            foreach (self::valuesChangedBy($node, $variable) as $value) {
                $faults[] = "{$node->getStartLine()}\tchanges \${$variable}->{$value} by hand";
            }

            $asserted = self::valueAssertedBy($node, $variable);

            if ($asserted !== null) {
                $faults[] = "{$node->getStartLine()}\tasserts \${$variable}->{$asserted} by itself";
            }
        }

        return $faults;
    }

    /**
     * The values of the Data the node makes another value of: in a type cast, a joined text or a function of PHP.
     *
     * @param  Node  $node
     * @param  string  $variable
     * @return list<string>
     */
    private static function valuesChangedBy(Node $node, string $variable): array
    {
        $sources = match (true) {
            $node instanceof Cast => [$node->expr],
            $node instanceof Concat => [
                $node->left,
                $node->right,
            ],
            $node instanceof FuncCall => array_column($node->args, 'value'),
            default => [],
        };

        $values = array_map(GivenDataReader::valueReadBy(?, $variable), $sources);

        return array_values(array_filter($values, is_string(...)));
    }

    /**
     * The value of the Data a static assert is handed alone, which cannot depend on the record; null for any other node.
     */
    private static function valueAssertedBy(Node $node, string $variable): string|null
    {
        $isAssert = $node instanceof StaticCall
            && $node->name instanceof Identifier
            && str_starts_with($node->name->toString(), self::ASSERT)
            && count($node->args) === 1
            && $node->args[0] instanceof Arg;

        if ($isAssert) {
            return GivenDataReader::valueReadBy($node->args[0]->value, $variable);
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * A change by hand, an assert of one value, a question about a left out value, plain sets and each value set on its
     * column by hand are found; a model that takes its Data with fillFromData, or works a value out of it, is not.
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
                    new FixtureCase(
                        'plain sets are found and become one call',
                        [
                            'tests/Fixtures/GivenData/Shelf.php',
                        ],
                        [
                            "14\tcreate sets every value of \$data one by one",
                            "27\tasks whether \$data->title was left out",
                            "31\tasks whether \$data->note was left out",
                            "25\tupdateWith sets every value of \$data one by one",
                            "46\tannotate sets \$data->note by hand",
                        ],
                        leftAfterTool: [
                            "37\tannotate sets \$data->note by hand",
                        ],
                    ),
                    new FixtureCase(
                        'a value set on its column by hand is found, beside values worked out; one fillFromData takes the place of the sets when the method sets the column of every value of the Data, and a set of only some values stays for a hand fix',
                        [
                            'tests/Fixtures/GivenData/Ledger.php',
                        ],
                        [
                            "18\tcreate sets \$data->title by hand",
                            "26\trename sets \$data->title by hand",
                        ],
                        leftAfterTool: [
                            "26\trename sets \$data->title by hand",
                        ],
                    ),
                    new FixtureCase(
                        'a call after other columns moves up, but not over a default the Data can replace',
                        [
                            'tests/Fixtures/GivenData/Bookcase.php',
                        ],
                        [
                            "18\tcreate sets columns before fillFromData",
                            "28\tcreateNamed sets columns before fillFromData",
                        ],
                        leftAfterTool: [
                            "28\tcreateNamed sets columns before fillFromData",
                        ],
                    ),
                    new FixtureCase(
                        'a change by hand and an assert of one value stay',
                        [
                            'tests/Fixtures/GivenData/Drawer.php',
                        ],
                        [
                            "16\tchanges \$data->title by hand",
                            "17\tasserts \$data->note by itself",
                        ],
                        leftAfterTool: [
                            "16\tchanges \$data->title by hand",
                            "17\tasserts \$data->note by itself",
                        ],
                    ),
                ];
            }
        };
    }
}
