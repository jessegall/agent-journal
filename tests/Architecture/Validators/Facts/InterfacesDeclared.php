<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Facts;

use Override;
use PhpParser\Node\Stmt\Interface_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The interfaces a file declares, by full name.
 *
 * @extends CodeValidator<string>
 */
final readonly class InterfacesDeclared extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'interfaces-declared-1';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        return array_values(array_filter(array_map(
            fn (Interface_ $interface) => $interface->namespacedName?->toString() ?? '',
            NodeIndex::findInstanceOf($file->statements, Interface_::class),
        ), fn (string $name) => $name !== ''));
    }

    // ----------[ Tests ]----------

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
                    new FixtureCase('every method of an interface or abstract class is described (1)', ['tests/Fixtures/ContractDescriptions/UndescribedContract.php'], [
                        'Tests\Fixtures\ContractDescriptions\UndescribedContract',
                    ]),
                    new FixtureCase('a method without a description is found (1)', ['tests/Fixtures/ContractDescriptions/UndescribedContract.php'], [
                        'Tests\Fixtures\ContractDescriptions\UndescribedContract',
                    ]),
                ];
            }
        };
    }
}
