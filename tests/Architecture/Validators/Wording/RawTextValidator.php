<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\Texts\FrontendTextReader;
use Tools\Refactoring\PHP\Support\Texts\PhpTextReader;
use Tools\Refactoring\PHP\Tools\Names\TextKeyWriter;

/**
 * Finds a text written in the code that a page or an agent shows. Each finding is "<line><TAB><text>".
 *
 * @extends CodeValidator<string>
 */
final readonly class RawTextValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'raw-text:7';
    }

    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tools/refactoring/PHP/Support/Texts/FrontendTextReader.php'),
            base_path('tools/refactoring/PHP/Support/Texts/PhpTextReader.php'),
            base_path('tools/refactoring/PHP/Support/Texts/TextPhrase.php'),
            base_path('tools/refactoring/PHP/Tools/Names/TextKeyWriter.php'),
        ];
    }

    #[Override]
    public function fileNames(): array
    {
        return [
            '*.php',
            '*.vue',
            '*.ts',
        ];
    }

    #[Override]
    public function paths(): array
    {
        return [
            base_path('app'),
            base_path('domain'),
            base_path('resources/js'),
        ];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (TextKeyWriter::leavesOut($file->path)) {
            return [];
        }

        $isPhp = str_ends_with($file->path, '.php');

        $texts = $isPhp
            ? new PhpTextReader()->textsOf($file->statements, $file->path)
            : new FrontendTextReader()->textsOf($file->code, $file->path, $file->path);

        $faults = [];

        foreach ($texts as $text) {
            if ($text->isMoved()) {
                $faults[] = "{$text->line}\t{$text->text}";
            }
        }

        return $faults;
    }

    #[Override]
    public function message(): string
    {
        return 'Write the text in the language file of its domain and look it up by its key. Move them all with php tools/refactor '
            .'text-keys --apply, then php tools/refactor frontend-texts --apply';
    }

    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new TextKeyWriter();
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
                    new FixtureCase(
                        'a text a page shows is found, a key and a name are not',
                        [
                            'tests/Fixtures/RawTexts/Notes.php',
                        ],
                        [
                            "12\tNo note yet",
                        ],
                    ),
                    new FixtureCase(
                        'a line of a Dockerfile and the marker the builder replaces are left',
                        [
                            'tests/Fixtures/RawTexts/DockerRecipe.php',
                        ],
                        [],
                    ),
                    new FixtureCase(
                        'a shell command is left',
                        [
                            'tests/Fixtures/RawTexts/ShellCommand.php',
                        ],
                        [],
                    ),
                    new FixtureCase(
                        'a piece of SQL or GraphQL is left',
                        [
                            'tests/Fixtures/RawTexts/QueryTexts.php',
                        ],
                        [],
                    ),
                    new FixtureCase(
                        'a line of program output is left',
                        [
                            'tests/Fixtures/RawTexts/ProgramOutput.php',
                        ],
                        [],
                    ),
                    new FixtureCase(
                        'the description of an artisan command is left',
                        [
                            'tests/Fixtures/RawTexts/QueueCommand.php',
                        ],
                        [],
                    ),
                    new FixtureCase(
                        'the names of the shipped catalog are left',
                        [
                            'tests/Fixtures/RawTexts/resources/catalog.php',
                        ],
                        [],
                    ),
                    new FixtureCase(
                        'a text given as a named argument of a page value is found',
                        [
                            'tests/Fixtures/RawTexts/StatusData.php',
                        ],
                        [
                            "22\tReconnecting…",
                            "23\tRetry",
                        ],
                    ),
                ];
            }
        };
    }
}
