<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Name;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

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

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase {};
    }
}
