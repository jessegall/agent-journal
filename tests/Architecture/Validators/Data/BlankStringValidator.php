<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\BlankStringReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Data\BlankStringWriter;

/**
 * A blank string literal in the code of the app, the domains or the tools: a value that is not there is an Option,
 * never a blank string. Tests, fixtures, language files and config are left out. Each fault is "line<TAB>place".
 *
 * @extends CodeValidator<string>
 */
final readonly class BlankStringValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'blank-strings:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return array_map(base_path(...), BlankStringReader::FOLDERS);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/BlankStringReader.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (! BlankStringReader::isJudged($file->path, base_path())) {
            return [];
        }

        $faults = [];

        foreach (BlankStringReader::blanksIn($file->statements) as $blank) {
            $faults[] = "{$blank->literal->getStartLine()}\t{$blank->position->value}";
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A value that is not there is an Option, never a blank string: php tools/refactor blank-strings --apply, '
            .'then fix by hand what it lists.';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new BlankStringWriter();
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                return [
                    new FixtureCase(
                        'a blank default of a parameter, a promoted property, a property and a constant is found',
                        [
                            'tests/Fixtures/BlankStrings/Defaults.php',
                        ],
                        [
                            "12\tconstant",
                            "14\tproperty default",
                            "17\tproperty default",
                            "20\tparameter default",
                        ],
                    ),
                    new FixtureCase(
                        'a blank string assigned, put in an array, compared, joined, passed, returned or given as a fallback is found by its place',
                        [
                            'tests/Fixtures/BlankStrings/Places.php',
                        ],
                        [
                            "14\tassignment",
                            "16\tarray item",
                            "16\tarray key",
                            "18\tcomparison",
                            "18\tcomparison",
                            "18\tcomparison",
                            "20\timplode glue",
                            "20\targument",
                            "22\tconcatenation",
                            "24\tfallback",
                            "24\tfallback",
                            "26\tfallback",
                            "26\tcomparison",
                            "28\treturn",
                            "33\tother",
                            "39\tenum case",
                        ],
                    ),
                    new FixtureCase(
                        'a text with something in it, a blank string in a comment, and the tests, language files and config inside a folder are not found',
                        [
                            'tests/Fixtures/BlankStrings/Kept.php',
                            'tests/Fixtures/BlankStrings/lang',
                            'tests/Fixtures/BlankStrings/config',
                            'tests/Fixtures/BlankStrings/domain',
                        ],
                        [],
                    ),
                    new FixtureCase(
                        'the tool makes a private method\'s blank default an Option and drops the glue of implode, leaving nothing',
                        [
                            'tests/Fixtures/BlankStrings/Labels.php',
                        ],
                        [
                            "17\tparameter default",
                            "19\tcomparison",
                            "28\timplode glue",
                            "33\targument",
                        ],
                        [],
                    ),
                    new FixtureCase(
                        'the tool makes a removal Str::remove, a looked-up local and a returned text Options, and asks an Option in place of its blank text, leaving nothing',
                        [
                            'tests/Fixtures/BlankStrings/Tags.php',
                        ],
                        [
                            "25\targument",
                            "30\tfallback",
                            "32\tcomparison",
                            "37\targument",
                            "37\tcomparison",
                            "42\tcomparison",
                            "50\tfallback",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
