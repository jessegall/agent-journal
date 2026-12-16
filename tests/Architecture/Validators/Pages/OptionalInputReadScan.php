<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Finds a request that reads an optional field by hand, a filled() guard or an empty-string check that gives null,
 * where ParsesOptionalInput already reads it.
 *
 * @extends CodeValidator<array{line: int, fault: string}>
 */
final readonly class OptionalInputReadScan extends CodeValidator
{
    /**
     * The presence validations.
     */
    private const array PRESENCE_VALIDATIONS = [
        'filled',
        'has',
    ];

    /**
     * The input reads.
     */
    private const array INPUT_READS = [
        'string',
        'input',
        'query',
        'str',
    ];

    /**
     * The fault.
     */
    private const string FAULT = 'reads an optional field by hand: use optionalString or optionalInteger of ParsesOptionalInput';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'optional-input-reads-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (! str_contains($file->path, '/Http/Requests/') || str_ends_with($file->path, '/ParsesOptionalInput.php')) {
            return [];
        }

        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassMethod::class) as $method) {
            $inputVariables = self::inputVariablesOf($method);

            foreach (NodeIndex::findInstanceOf($method->stmts ?? [], If_::class) as $validation) {
                if (self::givesNullOnMissingInput($validation, $inputVariables)) {
                    $results[] = [
                        'line' => $validation->getStartLine(),
                        'fault' => self::FAULT,
                    ];
                }
            }
        }

        return $results;
    }

    /**
     * @param  If_  $validation
     * @param  list<string>  $inputVariables
     * @return bool
     */
    private static function givesNullOnMissingInput(If_ $validation, array $inputVariables): bool
    {
        if (! self::returnsOnlyNull($validation)) {
            return false;
        }

        return self::isPresenceValidation($validation->cond) || self::isEmptyInputValidation($validation->cond, $inputVariables);
    }

    /**
     * @param  If_  $validation
     * @return bool
     */
    private static function returnsOnlyNull(If_ $validation): bool
    {
        if ($validation->else !== null || $validation->elseifs !== [] || count($validation->stmts) !== 1) {
            return false;
        }

        $statement = $validation->stmts[0];

        return $statement instanceof Return_
            && $statement->expr instanceof ConstFetch
            && $statement->expr->name->toLowerString() === 'null';
    }

    /**
     * @param  Node  $condition
     * @return bool
     */
    private static function isPresenceValidation(Node $condition): bool
    {
        if ($condition instanceof BooleanNot) {
            return self::isCurrentCall($condition->expr, self::PRESENCE_VALIDATIONS);
        }

        return self::isCurrentCall($condition, ['missing']);
    }

    /**
     * @param  Node  $condition
     * @param  list<string>  $inputVariables
     * @return bool
     */
    private static function isEmptyInputValidation(Node $condition, array $inputVariables): bool
    {
        if (! $condition instanceof Identical) {
            return false;
        }

        $sides = [
            $condition->left,
            $condition->right,
        ];

        $hasEmptyString = array_any($sides, self::isEmptyString(...));
        $readSide = array_values(array_filter($sides, fn (Node $side) => ! self::isEmptyString($side)))[0] ?? null;

        if (! $hasEmptyString || $readSide === null) {
            return false;
        }

        return self::readsInput($readSide) || self::isVariableIn($readSide, $inputVariables);
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isEmptyString(Node $node): bool
    {
        return $node instanceof String_ && $node->value === '';
    }

    /**
     * @param  Node  $node
     * @param  list<string>  $names
     * @return bool
     */
    private static function isVariableIn(Node $node, array $names): bool
    {
        return $node instanceof Variable && is_string($node->name) && in_array($node->name, $names, true);
    }

    /**
     * The variables the method fills from a read of its own input.
     *
     * @param  ClassMethod  $method
     * @return list<string>
     */
    private static function inputVariablesOf(ClassMethod $method): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Assign::class) as $assign) {
            if ($assign->var instanceof Variable && is_string($assign->var->name) && self::readsInput($assign->expr)) {
                $names[] = $assign->var->name;
            }
        }

        return $names;
    }

    /**
     * @param  Node  $expression
     * @return bool
     */
    private static function readsInput(Node $expression): bool
    {
        return NodeIndex::findFirst($expression, self::isInputRead(...)) !== null;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isInputRead(Node $node): bool
    {
        return self::isCurrentCall($node, self::INPUT_READS);
    }

    /**
     * @param  Node  $node
     * @param  list<string>  $methods
     * @return bool
     */
    private static function isCurrentCall(Node $node, array $methods): bool
    {
        return $node instanceof MethodCall
            && $node->var instanceof Variable
            && $node->var->name === 'this'
            && $node->name instanceof Node\Identifier
            && in_array($node->name->toString(), $methods, true);
    }

    // ----------[ Tests ]----------

    /**
     * A request reads an optional field through ParsesOptionalInput, never with its own filled() guard or empty-string check
     * that gives null.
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
                    new FixtureCase('a presence guard and an empty input validation are listed and a default and a plain value are not', [
                        'tests/Fixtures/OptionalInputReads',
                        'tests/Fixtures/OptionalInputReads/Http/Requests/NoteRequest.php',
                    ], [
                        [
                            'line' => 9,
                            'fault' => 'reads an optional field by hand: use optionalString or optionalInteger of ParsesOptionalInput',
                        ],
                        [
                            'line' => 20,
                            'fault' => 'reads an optional field by hand: use optionalString or optionalInteger of ParsesOptionalInput',
                        ],
                    ]),
                ];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_request_reads_an_optional_field_by_hand(): void
            {
                $folders = [
                    base_path('app'),
                    ...DomainFileReader::domainCode(),
                ];

                $this->assertNoResults($this->faultsIn($folders), 'Read each through ParsesOptionalInput: ');
            }

            public function test_a_presence_guard_and_an_empty_input_validation_are_listed_and_a_default_and_a_plain_value_are_not(): void
            {
                $faults = $this->faultsIn([base_path('tests/Fixtures/OptionalInputReads')]);
                $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

                sort($locations);

                $this->assertSame([
                    'tests/Fixtures/OptionalInputReads/Http/Requests/NoteRequest.php:20',
                    'tests/Fixtures/OptionalInputReads/Http/Requests/NoteRequest.php:9',
                ], $locations);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (CodeValidatorRegistry::findingsInFolders(OptionalInputReadScan::class, $folders) as $path => $results) {
                    foreach ($results as $result) {
                        $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
                    }
                }

                return $faults;
            }
        };
    }
}
