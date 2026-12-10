<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\Interface_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The interfaces a file declares, by full name.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class InterfacesDeclared extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'interfaces-declared-1';
    }

    public function collect(ParsedFile $file): array
    {
        return array_values(array_filter(array_map(
            fn (Interface_ $interface) => $interface->namespacedName?->toString() ?? '',
            NodeIndex::findInstanceOf($file->statements, Interface_::class),
        ), fn (string $name) => $name !== ''));
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                return [new FixtureCase('every method of an interface or abstract class is described (1)', ['tests/Deprecated/Fixtures/ContractDescriptions/UndescribedContract.php'], ['Tests\Fixtures\ContractDescriptions\UndescribedContract']), new FixtureCase('a method without a description is found (1)', ['tests/Deprecated/Fixtures/ContractDescriptions/UndescribedContract.php'], ['Tests\Fixtures\ContractDescriptions\UndescribedContract'])];
            }
        };
    }
}
