<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use PhpParser\Node\Stmt\Use_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each class a file imports, as the name it is used by and its full name joined by a bar, so a name written in a doc
 * comment can be read as the class it stands for.
 *
 * @extends CodeValidator<string>
 */
final readonly class ImportedNameScan extends CodeValidator
{
    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'imported-names-1';
    }

    #[Override]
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
                return [new FixtureCase('a trait with a missing requirement is listed (2)', ['tests/Fixtures/TraitInterfaces'], [])];
            }
        };
    }
}
