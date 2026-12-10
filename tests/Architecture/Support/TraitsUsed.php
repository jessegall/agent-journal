<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Name;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The traits a file's types use, by full name.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class TraitsUsed extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'traits-used-1';
    }

    public function collect(ParsedFile $file): array
    {
        $traits = [];

        foreach (NodeIndex::findInstanceOf($file->statements, TraitUse::class) as $traitUse) {
            array_push($traits, ...array_map(fn (Name $trait) => $trait->toString(), $traitUse->traits));
        }

        return $traits;
    }
}
