<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Every name a file's code refers to, as NameScan reads it.
 *
 * @extends ArchitectureValidator<NameUse>
 */
final readonly class NamesUsed extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'names-used-2';
    }

    public function collect(ParsedFile $file): array
    {
        return NameScan::of($file);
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
                $path = base_path('tests/Deprecated/Fixtures/NamesUsed/Uses.php');

                return [
                    new FixtureCase('an import, a return type and an instantiation are each a name used', ['tests/Deprecated/Fixtures/NamesUsed/Uses.php'], [
                        new NameUse($path, 7, 'DateTimeImmutable', NameType::Import),
                        new NameUse($path, 11, 'DateTimeImmutable', NameType::Type),
                        new NameUse($path, 13, 'DateTimeImmutable', NameType::Instantiation),
                    ]),
                ];
            }
        };
    }
}
