<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Reflection\Reflector;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\BinaryOp\Equal;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotEqual;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Switch_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The fixed values code compares a value with: the string or class constant on a side of ==, ===, != or !==, a switch
 * case, a match arm and an in_array list, and the class of an instanceof. A string is found by its text, a class by its
 * full name, each with its line, for a test to judge which of them name a driver.
 *
 * @extends CodeValidator<array{line: int, value: string}>
 */
final readonly class ComparedValueScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'compared-values-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::find($file->statements, fn (Node $node) => true) as $node) {
            foreach (self::comparedIn($node) as $compared) {
                $value = self::valueOf($compared);

                if ($value !== null) {
                    $found[] = [
                        'line' => $compared->getStartLine(),
                        'value' => $value,
                    ];
                }
            }
        }

        return $found;
    }

    /**
     * The operands the node compares against.
     *
     * @param  Node  $node
     * @return list<Node>
     */
    private static function comparedIn(Node $node): array
    {
        return match (true) {
            $node instanceof Identical, $node instanceof NotIdentical,
            $node instanceof Equal, $node instanceof NotEqual => [
                $node->left,
                $node->right,
            ],
            $node instanceof Instanceof_ => [$node->class],
            $node instanceof Switch_ => array_values(array_filter(array_map(fn (Node\Stmt\Case_ $case) => $case->cond, $node->cases))),
            $node instanceof Match_ => array_merge(...array_map(fn (Node\MatchArm $arm) => $arm->conds ?? [], $node->arms)),
            $node instanceof FuncCall && $node->name instanceof Name && $node->name->toLowerString() === 'in_array' => self::listedIn($node),
            default => [],
        };
    }

    /**
     * @param  FuncCall  $call
     * @return list<Node>
     */
    private static function listedIn(FuncCall $call): array
    {
        $list = $call->args[1] ?? null;

        if (! $list instanceof Arg || ! $list->value instanceof Array_) {
            return [];
        }

        return array_values(array_map(fn (ArrayItem $item) => $item->value, $list->value->items));
    }

    /**
     * @param  Node  $operand
     * @return string|null
     */
    private static function valueOf(Node $operand): string|null
    {
        return match (true) {
            $operand instanceof String_ => $operand->value,
            $operand instanceof ClassConstFetch && $operand->class instanceof Name => $operand->class->toString(),
            $operand instanceof Name => $operand->toString(),
            default => null,
        };
    }

    // ----------[ Tests ]----------

    /**
     * No code outside a driver's own folder asks which driver it runs on: no driver's key, label or hook protocol, and no
     * class of a driver's own folder, is compared with a value, matched or tested with instanceof. What differs between
     * drivers is declared by each driver and asked of it.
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
                    new FixtureCase('no code validations which driver it runs on', ['tests/Fixtures/DriverChecks'], [
                        [
                            'line' => 18,
                            'value' => 'claude.stream-json',
                        ],
                        [
                            'line' => 24,
                            'value' => 'codex',
                        ],
                        [
                            'line' => 31,
                            'value' => 'App\Drivers\Claude\Hooks',
                        ],
                    ]),
                    new FixtureCase('a validation by label key or class is found and matching two records passes', ['tests/Fixtures/DriverChecks'], [
                        [
                            'line' => 18,
                            'value' => 'claude.stream-json',
                        ],
                        [
                            'line' => 24,
                            'value' => 'codex',
                        ],
                        [
                            'line' => 31,
                            'value' => 'App\Drivers\Claude\Hooks',
                        ],
                    ]),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = "Ask the driver for what differs instead of checking which driver it is:\n";

            /**
             * The fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/DriverChecks';

            public function test_no_code_validations_which_driver_it_runs_on(): void
            {
                $this->assertNoResults($this->validatesIn([
                    app_path(),
                    ...DomainFileReader::domainCode(),
                ]), self::HOW_TO_FIX);
            }

            public function test_a_validation_by_label_key_or_class_is_found_and_matching_two_records_passes(): void
            {
                $fixture = self::FIXTURES.'/Greeting.php';

                $this->assertSame([
                    "{$fixture}:18",
                    "{$fixture}:24",
                    "{$fixture}:31",
                ], $this->validatesIn([base_path(self::FIXTURES)]));
            }

            /**
             * Each place in the folders that compares a value with a driver's identity, as path:line.
             *
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function validatesIn(array $folders): array
            {
                [$names, $namespaces] = $this->driverIdentities();
                $validations = [];

                foreach (CodeValidatorRegistry::findingsInFolders(ComparedValueScan::class, $folders) as $path => $values) {
                    $isSameFolder = array_any($namespaces, fn (string $folder, string $namespace) => str_starts_with($path, $folder.'/'));

                    foreach ($isSameFolder ? [] : $values as $compared) {
                        $namesDriver = in_array($compared['value'], $names, true)
                            || array_any(array_keys($namespaces), fn (string $namespace) => str_starts_with($compared['value'], $namespace.'\\'));

                        if ($namesDriver) {
                            $validations[] = substr($path, strlen(base_path()) + 1).':'.$compared['line'];
                        }
                    }
                }

                return $validations;
            }

            /**
             * Every driver's key and every provider's word, and the folder of each driver's namespace.
             *
             * @return array{list<string>, array<string, string>}
             */
            private function driverIdentities(): array
            {
                $names = [];
                $namespaces = [];

                foreach ([
                    'Claude',
                    'Codex',
                ] as $program) {
                    $folder = base_path("app/Drivers/{$program}");

                    $namespaces["App\\Drivers\\{$program}"] = $folder;

                    foreach (ParsedFile::filesMatching("{$folder}/*.php") as $file) {
                        $names = [
                            ...$names,
                            ...$this->identitiesOf($file),
                        ];
                    }
                }

                return [
                    array_values(array_unique($names)),
                    $namespaces,
                ];
            }

            /**
             * The KEY and PROVIDER words a class of a driver's folder declares, and the key a driver states.
             *
             * @param  string  $file
             * @return list<string>
             */
            private function identitiesOf(string $file): array
            {
                $words = [];

                foreach (ParsedFile::fromPath($file)->classNames() as $class) {
                    if (Reflector::matchesType($class, Driver::class)) {
                        $words[] = $class::key();
                    }

                    foreach ([
                        'KEY',
                        'PROVIDER',
                    ] as $constant) {
                        $name = "{$class}::{$constant}";

                        if (defined($name)) {
                            $words[] = (string) constant($name);
                        }
                    }
                }

                return $words;
            }
        };
    }
}
