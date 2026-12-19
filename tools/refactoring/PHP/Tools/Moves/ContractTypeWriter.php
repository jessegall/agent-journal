<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Moves;

use App\Engine\Options\Option;
use InvalidArgumentException;
use Override;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\ContractTypesStep;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Points every file that uses a class only as a type, in a parameter, a property or a return, or in the domain(...) of a
 * test, at a contract of the same short name the class fills in, by importing the contract in its place. A file that
 * uses the class any other way, such as with new, is left as it is. Takes the class and the contract: contract-types <Class> <Contract>.
 */
final class ContractTypeWriter extends RefactorTool implements ArgumentReceiver
{
    public function __construct(private readonly string $class, private readonly string $contract) {}

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $refusal = new InvalidArgumentException('Name the class and the contract that takes its place.');
        $class = Option::fromArraysValue($arguments, 0)->getOrThrow($refusal);
        $contract = Option::fromArraysValue($arguments, 1)->getOrThrow($refusal);

        return new self(ltrim($class, '\\'), ltrim($contract, '\\'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [new ContractTypesStep($this->class, $this->contract), UnusedImportDropper::class];
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'A file that takes the class only as a type imports its contract; one that makes the class is left.',
                        new ContractTypeWriter(
                            'Tests\Fixtures\RefactorTools\ContractTypes\Shelf',
                            'Tests\Fixtures\RefactorTools\ContractTypes\Contracts\Shelf',
                        ),
                        [
                            'tests/Fixtures/RefactorTools/ContractTypes/Reader.php',
                            'tests/Fixtures/RefactorTools/ContractTypes/Maker.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'A contract with a name of its own takes the place of the class as a type, also where the class is made.',
                        new ContractTypeWriter(
                            'Tests\Fixtures\RefactorTools\ContractTypes\Shelf',
                            'Tests\Fixtures\RefactorTools\ContractTypes\Contracts\BookHolder',
                        ),
                        ['tests/Fixtures/RefactorTools/ContractTypes/Opener.php'],
                    ),
                ];
            }
        };
    }
}
