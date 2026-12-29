<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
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
            $node instanceof Equal, $node instanceof NotEqual => [$node->left, $node->right],
            $node instanceof Instanceof_ => [$node->class],
            $node instanceof Switch_ => array_values(
                array_filter(array_map(fn (Node\Stmt\Case_ $case) => $case->cond, $node->cases)),
            ),
            $node instanceof Match_ => array_merge(
                ...array_map(fn (Node\MatchArm $arm) => $arm->conds ?? [], $node->arms),
            ),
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

    /**
     * Each place that compares a value with another driver's identity, as path:line.
     *
     * @param  array<string, list<array{line: int, value: string}>>  $facts
     * @param  list<AccountProvider>  $providers
     * @return list<string>
     */
    public static function validationsIn(array $facts, array $providers): array
    {
        $owners = array_map(self::ownerOf(...), $providers);
        $validations = [];

        foreach ($facts as $path => $values) {
            $others = array_filter($owners, static fn (array $owner): bool => ! str_starts_with($path, $owner['folder'].'/'));

            foreach ($values as $compared) {
                if (array_any($others, static fn (array $owner): bool => self::names($owner, $compared['value']))) {
                    $validations[] = CodeValidatorRegistry::relativePathOf($path).':'.$compared['line'];
                }
            }
        }

        return $validations;
    }

    /**
     * The provider's namespace, the folder it lies in, and the words that name it: its key, its program's name and the
     * key of each of its drivers.
     *
     * @return array{namespace: string, folder: string, words: list<string>}
     */
    private static function ownerOf(AccountProvider $provider): array
    {
        $class = Reflector::of($provider);
        $driverKeys = array_map(static fn (string $driver): string => $driver::key(), $provider->drivers());

        return [
            'namespace' => $class->namespaceName(),
            'folder' => dirname($class->fileName()->get()),
            'words' => [$provider->key(), $provider->executableName(), ...$driverKeys],
        ];
    }

    /**
     * Whether the compared value is one of the provider's words or a class of its namespace.
     *
     * @param  array{namespace: string, folder: string, words: list<string>}  $owner
     */
    private static function names(array $owner, string $value): bool
    {
        return in_array($value, $owner['words'], true) || str_starts_with($value, $owner['namespace'].'\\');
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

            private const string HOW_TO_FIX = "Ask the driver for what differs instead of checking which driver it is:\n";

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

                $this->assertSame(["{$fixture}:18", "{$fixture}:24", "{$fixture}:31"], $this->validatesIn([
                    base_path(self::FIXTURES),
                ]));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function validatesIn(array $folders): array
            {
                return ComparedValueScan::validationsIn(
                    CodeValidatorRegistry::findingsInFolders(ComparedValueScan::class, $folders),
                    $this->app->make(AccountProviderRegistry::class)->all(),
                );
            }
        };
    }
}
