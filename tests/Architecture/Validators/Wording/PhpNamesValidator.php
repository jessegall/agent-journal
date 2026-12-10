<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Support\DeclaredName;
use Tests\Architecture\Support\DeclaredNames;
use Tests\Architecture\Support\ProjectNames;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The names one PHP file declares, with the parents of the classes that use each trait; NamesFollowTheRulesTest and
 * the rename tool read them across files, and NameGrammar judges them.
 *
 * @extends ArchitectureValidator<array{names: list<DeclaredName>, traitUserParents: array<string, list<string>>}>
 */
final readonly class PhpNamesValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'php-names:1';
    }

    public function codeFiles(): array
    {
        return [
            __DIR__.'/../Support/DeclaredNames.php',
            __DIR__.'/../Support/DeclaredName.php',
            __DIR__.'/../Support/PromotedParameters.php',
            __DIR__.'/../Support/NameWords.php',
        ];
    }

    public function collect(ParsedFile $file): array
    {
        $path = ProjectNames::projectPath($file->path, dirname(__DIR__, 3));

        return [DeclaredNames::factsIn($path, $file->statements)];
    }

    public function message(): string
    {
        return 'Rename each name at its source: php tools/refactor rename --map=<word>:<new word>,...';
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
