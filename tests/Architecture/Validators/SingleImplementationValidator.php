<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Interface_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * A class that is the only implementation of a contract carries the contract's name: per file it gives every class,
 * enum and interface with the interfaces each implements or extends, and across files the faults.
 *
 * @phpstan-type Declaration array{type: string, name: string, implements: list<string>, isAbstract: bool, line: int}
 *
 * @extends ArchitectureValidator<Declaration>
 */
final readonly class SingleImplementationValidator extends ArchitectureValidator
{
    public function key(): string
    {
        return 'single-implementations:1';
    }

    public function collect(ParsedFile $file): array
    {
        $declarations = [];

        foreach (NodeIndex::find($file->statements, self::isDeclaration(...)) as $node) {
            if ($node->namespacedName === null) {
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

    private static function isDeclaration(Node $node): bool
    {
        return $node instanceof Class_ || $node instanceof Enum_ || $node instanceof Interface_;
    }

    /**
     * The interfaces a class or enum implements, or an interface extends: an interface that extends a contract counts as
     * one more way to implement it.
     *
     * @return list<string>
     */
    private static function implementedBy(Class_|Enum_|Interface_ $node): array
    {
        $named = $node instanceof Interface_ ? $node->extends : $node->implements;

        return array_map(static fn (Node\Name $name) => $name->toString(), $named);
    }

    /**
     * The namespace that owns a contract: everything before its Contracts folder, such as App\\ or Domain\\Tasks\\.
     */
    private static function ownerOf(string $contract): string
    {
        return substr($contract, 0, (int) strpos($contract, '\\Contracts\\') + 1);
    }

    private static function shortName(string $name): string
    {
        $pieces = explode('\\', $name);

        return end($pieces);
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('every only implementation carries its contracts name', ['tests/Fixtures/SingleImplementations'], [['type' => 'interface', 'name' => 'Tests\Fixtures\SingleImplementations\Contracts\Clock', 'implements' => [], 'isAbstract' => false, 'line' => 10], ['type' => 'interface', 'name' => 'Tests\Fixtures\SingleImplementations\Contracts\Mailer', 'implements' => [], 'isAbstract' => false, 'line' => 10], ['type' => 'interface', 'name' => 'Tests\Fixtures\SingleImplementations\Contracts\Store', 'implements' => [], 'isAbstract' => false, 'line' => 10], ['type' => 'interface', 'name' => 'Tests\Fixtures\SingleImplementations\Core\Contracts\Ledger', 'implements' => [], 'isAbstract' => false, 'line' => 10], ['type' => 'class', 'name' => 'Tests\Fixtures\SingleImplementations\DatabaseClock', 'implements' => ['Tests\Fixtures\SingleImplementations\Contracts\Clock'], 'isAbstract' => false, 'line' => 12], ['type' => 'class', 'name' => 'Tests\Fixtures\SingleImplementations\FileStore', 'implements' => ['Tests\Fixtures\SingleImplementations\Contracts\Store'], 'isAbstract' => false, 'line' => 12], ['type' => 'class', 'name' => 'Tests\Fixtures\SingleImplementations\Mailer', 'implements' => ['Tests\Fixtures\SingleImplementations\Contracts\Mailer'], 'isAbstract' => false, 'line' => 12], ['type' => 'class', 'name' => 'Tests\Fixtures\SingleImplementations\MemoryStore', 'implements' => ['Tests\Fixtures\SingleImplementations\Contracts\Store'], 'isAbstract' => false, 'line' => 12], ['type' => 'class', 'name' => 'Tests\Fixtures\SingleImplementations\Module\TaskLedger', 'implements' => ['Tests\Fixtures\SingleImplementations\Core\Contracts\Ledger'], 'isAbstract' => false, 'line' => 12]]), new FixtureCase('an only implementation of another name is listed and named shared or other owners ones are not', ['tests/Fixtures/SingleImplementations'], [['type' => 'interface', 'name' => 'Tests\Fixtures\SingleImplementations\Contracts\Clock', 'implements' => [], 'isAbstract' => false, 'line' => 10], ['type' => 'interface', 'name' => 'Tests\Fixtures\SingleImplementations\Contracts\Mailer', 'implements' => [], 'isAbstract' => false, 'line' => 10], ['type' => 'interface', 'name' => 'Tests\Fixtures\SingleImplementations\Contracts\Store', 'implements' => [], 'isAbstract' => false, 'line' => 10], ['type' => 'interface', 'name' => 'Tests\Fixtures\SingleImplementations\Core\Contracts\Ledger', 'implements' => [], 'isAbstract' => false, 'line' => 10], ['type' => 'class', 'name' => 'Tests\Fixtures\SingleImplementations\DatabaseClock', 'implements' => ['Tests\Fixtures\SingleImplementations\Contracts\Clock'], 'isAbstract' => false, 'line' => 12], ['type' => 'class', 'name' => 'Tests\Fixtures\SingleImplementations\FileStore', 'implements' => ['Tests\Fixtures\SingleImplementations\Contracts\Store'], 'isAbstract' => false, 'line' => 12], ['type' => 'class', 'name' => 'Tests\Fixtures\SingleImplementations\Mailer', 'implements' => ['Tests\Fixtures\SingleImplementations\Contracts\Mailer'], 'isAbstract' => false, 'line' => 12], ['type' => 'class', 'name' => 'Tests\Fixtures\SingleImplementations\MemoryStore', 'implements' => ['Tests\Fixtures\SingleImplementations\Contracts\Store'], 'isAbstract' => false, 'line' => 12], ['type' => 'class', 'name' => 'Tests\Fixtures\SingleImplementations\Module\TaskLedger', 'implements' => ['Tests\Fixtures\SingleImplementations\Core\Contracts\Ledger'], 'isAbstract' => false, 'line' => 12]])];
    }
}
