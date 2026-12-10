<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\Use_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Each class a file imports, as the name it is used by and its full name joined by a bar, so a name written in a doc
 * comment can be read as the class it stands for.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ImportedNameScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'imported-names-1';
    }

    public function collect(ParsedFile $file): array
    {
        $imported = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Use_::class) as $use) {
            if ($use->type !== Use_::TYPE_NORMAL) {
                continue;
            }

            foreach ($use->uses as $item) {
                $imported[] = $item->getAlias()->toString().'|'.$item->name->toString();
            }
        }

        return $imported;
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
                return [new FixtureCase('a trait with a missing requirement is listed (2)', ['tests/Deprecated/Fixtures/TraitInterfaces'], [])];
            }
        };
    }
}
