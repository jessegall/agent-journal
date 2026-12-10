<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Support\Placement;
use Tests\Support\ScanCache\ParsedFile;

/**
 * What one file holds for the placement of free classes: the words of its folders, the types it declares with their
 * bases and contracts, its imports and the classes it names. Placement judges them across files.
 *
 * @extends ArchitectureValidator<array<string, mixed>>
 */
final readonly class PlacementValidator extends ArchitectureValidator
{
    public function key(): string
    {
        return 'placement:2';
    }

    public function collect(ParsedFile $file): array
    {
        return Placement::placementFactsIn($file->path, $file->code, $file->writtenStatements);
    }

    public function message(): string
    {
        return 'Move each free class to where its users meet: php tools/refactor place-classes --apply';
    }
}
