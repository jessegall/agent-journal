<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Interface_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A class that is the only implementation of a contract carries the contract's name: per file it gives every class,
 * enum and interface with the interfaces each implements or extends, and across files the faults.
 *
 * @phpstan-type Declaration array{type: string, name: string, implements: list<string>, isAbstract: bool, line: int}
 *
 * @extends CodeValidator<Declaration>
 */
final readonly class SingleImplementationValidator extends CodeValidator
{
    /**
     * The end of a contract's name that makes it a kind of step, whose implementations are named for what they do.
     */
    private const string MIDDLEWARE_SUFFIX = 'Middleware';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'single-implementations:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $declarations = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $node) {
            if (! self::isDeclaration($node) || $node->namespacedName === null) {
                continue;
            }

            $declarations[] = [
                'type' => $node instanceof Interface_ ? 'interface' : 'class',
                'name' => $node->namespacedName->toString(),
                'implements' => self::implementedBy($node),
                'isAbstract' => $node instanceof Class_ && $node->isAbstract(),
                'line' => $node->getStartLine(),
            ];
        }

        return $declarations;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Name each only implementation of a contract after the contract, and import the contract as <Name>Contract.';
    }

    /**
     * The classes that are the only implementation of a contract and so carry its name, as "file:line<TAB>fault".
     *
     * @param  list<array{type: string, name: string, implements: list<string>, isAbstract: bool, file: string, line: int}>  $declarations
     * @return list<string>
     */
    public static function faultsOf(array $declarations): array
    {
        $contracts = [];
        $implementations = [];

        foreach ($declarations as $declaration) {
            if ($declaration['type'] === 'interface' && str_contains($declaration['name'], '\\Contracts\\')) {
                $contracts[$declaration['name']] = true;
            }

            foreach ($declaration['implements'] as $contract) {
                $implementations[$contract][] = $declaration;
            }
        }

        $faults = [];

        foreach (array_keys($contracts) as $contract) {
            $implementers = $implementations[$contract] ?? [];

            if (count($implementers) !== 1) {
                continue;
            }

            $only = $implementers[0];
            $shortName = self::shortName($only['name']);
            $contractName = self::shortName($contract);

            if ($only['type'] === 'interface' || $only['isAbstract'] || $shortName === $contractName) {
                continue;
            }

            // A class of another owner fills a contract its owner declares for others, so it says what it fills it with.
            if (! str_starts_with($only['name'], self::ownerOf($contract))) {
                continue;
            }

            // An event says what happened; the group it joins, however few join it, is no name for it.
            if (str_contains($only['name'], '\\Events\\')) {
                continue;
            }

            // A middleware contract names a kind of step; each step is named for what it does, however few there are.
            if (str_ends_with($contractName, self::MIDDLEWARE_SUFFIX)) {
                continue;
            }

            // A class that implements two contracts cannot carry both names; it keeps its own.
            $declaredContracts = array_filter($only['implements'], static fn (string $named) => isset($contracts[$named]));

            if (count($declaredContracts) > 1) {
                continue;
            }

            $faults[] = "{$only['file']}:{$only['line']}\tclass {$shortName} is the only implementation of {$contract}: "
                ."name it {$contractName} and import the contract as {$contractName}Contract";
        }

        sort($faults);

        return $faults;
    }

    /**
     * Whether the type is one that implements or extends: a class, an enum or an interface.
     *
     * @param  ClassLike  $node
     *
     * @phpstan-assert-if-true Class_|Enum_|Interface_ $node
     *
     * @return bool
     */
    private static function isDeclaration(ClassLike $node): bool
    {
        return $node instanceof Class_ || $node instanceof Enum_ || $node instanceof Interface_;
    }

    /**
     * The interfaces a class or enum implements, or an interface extends: an interface that extends a contract counts as
     * one more way to implement it.
     *
     * @param  Class_|Enum_|Interface_  $node
     * @return list<string>
     */
    private static function implementedBy(Class_|Enum_|Interface_ $node): array
    {
        $named = $node instanceof Interface_ ? $node->extends : $node->implements;

        return array_values(array_map(static fn (Node\Name $name) => $name->toString(), $named));
    }

    /**
     * The namespace that owns a contract: everything before its Contracts folder, such as App\\ or Domain\\Tasks\\.
     */
    private static function ownerOf(string $contract): string
    {
        return substr($contract, 0, (int) strpos($contract, '\\Contracts\\') + 1);
    }

    /**
     * @param  string  $name
     * @return string
     */
    private static function shortName(string $name): string
    {
        $pieces = explode('\\', $name);

        return end($pieces);
    }

    // ----------[ Tests ]----------

    /**
     * A contract that exactly one class implements is that class's name: the class is simply what the contract says, and
     * imports the contract with a Contract alias. SingleImplementationValidator lists every other.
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
                    new FixtureCase('every only implementation carries its contracts name', ['tests/Fixtures/SingleImplementations'], [
                        [
                            'type' => 'interface',
                            'name' => 'Tests\Fixtures\SingleImplementations\Contracts\Clock',
                            'implements' => [],
                            'isAbstract' => false,
                            'line' => 10,
                        ],
                        [
                            'type' => 'interface',
                            'name' => 'Tests\Fixtures\SingleImplementations\Contracts\Mailer',
                            'implements' => [],
                            'isAbstract' => false,
                            'line' => 10,
                        ],
                        [
                            'type' => 'interface',
                            'name' => 'Tests\Fixtures\SingleImplementations\Contracts\RequestMiddleware',
                            'implements' => [],
                            'isAbstract' => false,
                            'line' => 10,
                        ],
                        [
                            'type' => 'interface',
                            'name' => 'Tests\Fixtures\SingleImplementations\Contracts\Store',
                            'implements' => [],
                            'isAbstract' => false,
                            'line' => 10,
                        ],
                        [
                            'type' => 'interface',
                            'name' => 'Tests\Fixtures\SingleImplementations\Core\Contracts\Ledger',
                            'implements' => [],
                            'isAbstract' => false,
                            'line' => 10,
                        ],
                        [
                            'type' => 'class',
                            'name' => 'Tests\Fixtures\SingleImplementations\DatabaseClock',
                            'implements' => [
                                'Tests\Fixtures\SingleImplementations\Contracts\Clock',
                            ],
                            'isAbstract' => false,
                            'line' => 12,
                        ],
                        [
                            'type' => 'class',
                            'name' => 'Tests\Fixtures\SingleImplementations\FileStore',
                            'implements' => [
                                'Tests\Fixtures\SingleImplementations\Contracts\Store',
                            ],
                            'isAbstract' => false,
                            'line' => 12,
                        ],
                        [
                            'type' => 'class',
                            'name' => 'Tests\Fixtures\SingleImplementations\Mailer',
                            'implements' => [
                                'Tests\Fixtures\SingleImplementations\Contracts\Mailer',
                            ],
                            'isAbstract' => false,
                            'line' => 12,
                        ],
                        [
                            'type' => 'class',
                            'name' => 'Tests\Fixtures\SingleImplementations\MemoryStore',
                            'implements' => [
                                'Tests\Fixtures\SingleImplementations\Contracts\Store',
                            ],
                            'isAbstract' => false,
                            'line' => 12,
                        ],
                        [
                            'type' => 'class',
                            'name' => 'Tests\Fixtures\SingleImplementations\Module\TaskLedger',
                            'implements' => [
                                'Tests\Fixtures\SingleImplementations\Core\Contracts\Ledger',
                            ],
                            'isAbstract' => false,
                            'line' => 12,
                        ],
                        [
                            'type' => 'class',
                            'name' => 'Tests\Fixtures\SingleImplementations\TrimInputMiddleware',
                            'implements' => [
                                'Tests\Fixtures\SingleImplementations\Contracts\RequestMiddleware',
                            ],
                            'isAbstract' => false,
                            'line' => 12,
                        ],
                    ]),
                    new FixtureCase('an only implementation of another name is listed and named shared or other owners ones are not', ['tests/Fixtures/SingleImplementations'], [
                        [
                            'type' => 'interface',
                            'name' => 'Tests\Fixtures\SingleImplementations\Contracts\Clock',
                            'implements' => [],
                            'isAbstract' => false,
                            'line' => 10,
                        ],
                        [
                            'type' => 'interface',
                            'name' => 'Tests\Fixtures\SingleImplementations\Contracts\Mailer',
                            'implements' => [],
                            'isAbstract' => false,
                            'line' => 10,
                        ],
                        [
                            'type' => 'interface',
                            'name' => 'Tests\Fixtures\SingleImplementations\Contracts\RequestMiddleware',
                            'implements' => [],
                            'isAbstract' => false,
                            'line' => 10,
                        ],
                        [
                            'type' => 'interface',
                            'name' => 'Tests\Fixtures\SingleImplementations\Contracts\Store',
                            'implements' => [],
                            'isAbstract' => false,
                            'line' => 10,
                        ],
                        [
                            'type' => 'interface',
                            'name' => 'Tests\Fixtures\SingleImplementations\Core\Contracts\Ledger',
                            'implements' => [],
                            'isAbstract' => false,
                            'line' => 10,
                        ],
                        [
                            'type' => 'class',
                            'name' => 'Tests\Fixtures\SingleImplementations\DatabaseClock',
                            'implements' => [
                                'Tests\Fixtures\SingleImplementations\Contracts\Clock',
                            ],
                            'isAbstract' => false,
                            'line' => 12,
                        ],
                        [
                            'type' => 'class',
                            'name' => 'Tests\Fixtures\SingleImplementations\FileStore',
                            'implements' => [
                                'Tests\Fixtures\SingleImplementations\Contracts\Store',
                            ],
                            'isAbstract' => false,
                            'line' => 12,
                        ],
                        [
                            'type' => 'class',
                            'name' => 'Tests\Fixtures\SingleImplementations\Mailer',
                            'implements' => [
                                'Tests\Fixtures\SingleImplementations\Contracts\Mailer',
                            ],
                            'isAbstract' => false,
                            'line' => 12,
                        ],
                        [
                            'type' => 'class',
                            'name' => 'Tests\Fixtures\SingleImplementations\MemoryStore',
                            'implements' => [
                                'Tests\Fixtures\SingleImplementations\Contracts\Store',
                            ],
                            'isAbstract' => false,
                            'line' => 12,
                        ],
                        [
                            'type' => 'class',
                            'name' => 'Tests\Fixtures\SingleImplementations\Module\TaskLedger',
                            'implements' => [
                                'Tests\Fixtures\SingleImplementations\Core\Contracts\Ledger',
                            ],
                            'isAbstract' => false,
                            'line' => 12,
                        ],
                        [
                            'type' => 'class',
                            'name' => 'Tests\Fixtures\SingleImplementations\TrimInputMiddleware',
                            'implements' => [
                                'Tests\Fixtures\SingleImplementations\Contracts\RequestMiddleware',
                            ],
                            'isAbstract' => false,
                            'line' => 12,
                        ],
                    ]),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = 'Name each class after its contract and import the contract as <Name>Contract: ';

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/SingleImplementations';

            #[TimeLimit(seconds: 10, reason: 'It parses every class of app and the domains, in a PHP process of its own.')]
            public function test_every_only_implementation_carries_its_contracts_name(): void
            {
                $output = $this->validateOutput('app', 'domain');

                $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
            }

            public function test_an_only_implementation_of_another_name_is_listed_and_named_shared_or_other_owners_ones_are_not(): void
            {
                preg_match_all('/\tclass (\w+) is the only implementation/', $this->validateOutput(self::FIXTURE), $listed);

                $this->assertSame(['DatabaseClock'], $listed[1]);
            }

            /**
             * @param  string  ...$paths
             * @return string
             */
            private function validateOutput(string ...$paths): string
            {
                $declarationsByFile = self::validatorFindings(SingleImplementationValidator::class, array_values($paths));
                $declarations = [];

                foreach ($declarationsByFile as $path => $fileDeclarations) {
                    /** @var list<array{type: string, name: string, implements: list<string>, isAbstract: bool, line: int}> $fileDeclarations */
                    foreach ($fileDeclarations as $declaration) {
                        $declarations[] = [
                            ...$declaration,
                            'file' => $path,
                        ];
                    }
                }

                return implode("\n", SingleImplementationValidator::faultsOf($declarations));
            }
        };
    }
}
