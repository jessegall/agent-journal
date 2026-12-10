<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Validators\SingleImplementationValidator;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A contract that exactly one class implements is that class's name: the class is simply what the contract says, and
 * imports the contract with a Contract alias. SingleImplementationValidator lists every other.
 */
final class SingleImplementationsTest extends TestCase
{
    private const string HOW_TO_FIX = 'Name each class after its contract and import the contract as <Name>Contract: ';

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

    private function validateOutput(string ...$paths): string
    {
        $declarationsByFile = self::validatorFindings(SingleImplementationValidator::class, array_values($paths));
        $declarations = [];

        foreach ($declarationsByFile as $path => $fileDeclarations) {
            /** @var list<array{type: string, name: string, implements: list<string>, isAbstract: bool, line: int}> $fileDeclarations */
            foreach ($fileDeclarations as $declaration) {
                $declarations[] = [...$declaration, 'file' => $path];
            }
        }

        return implode("\n", SingleImplementationValidator::faultsOf($declarations));
    }
}
