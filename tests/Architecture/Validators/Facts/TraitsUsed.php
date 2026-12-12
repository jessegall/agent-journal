<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Facts;

use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The traits a file's types use, by full name.
 *
 * @extends CodeValidator<string>
 */
final readonly class TraitsUsed extends CodeValidator
{
    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'traits-used-1';
    }

    #[Override]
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
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
