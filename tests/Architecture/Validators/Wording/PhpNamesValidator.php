<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Support\DeclaredName;
use Tests\Architecture\Support\DeclaredNameReader;
use Tests\Architecture\Support\ProjectNameReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The names one PHP file declares, with the parents of the classes that use each trait; NamesFollowTheRulesTest and
 * the rename tool read them across files, and NameGrammar judges them.
 *
 * @extends CodeValidator<array{names: list<DeclaredName>, traitUserParents: array<string, list<string>>}>
 */
final readonly class PhpNamesValidator extends CodeValidator
{
    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'php-names:1';
    }

    #[Override]
    public function codeFiles(): array
    {
        return [
            __DIR__.'/../Support/DeclaredNameReader.php',
            __DIR__.'/../Support/DeclaredName.php',
            __DIR__.'/../Support/PromotedParameterReader.php',
            __DIR__.'/../Support/NameWordSplitter.php',
        ];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = ProjectNameReader::projectPath($file->path, dirname(__DIR__, 3));

        return [DeclaredNameReader::factsIn($path, $file->statements)];
    }

    #[Override]
    public function message(): string
    {
        return 'Rename each name at its source: php tools/refactor rename --map=<word>:<new word>,...';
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
