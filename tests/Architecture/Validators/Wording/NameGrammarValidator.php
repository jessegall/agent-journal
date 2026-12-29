<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DeclaredName;
use Tests\Architecture\Support\DeclaredNameReader;
use Tests\Architecture\Support\NameGrammar;
use Tests\Architecture\Support\NameVocabulary;
use Tests\Architecture\Support\ProjectNameReader;
use Tests\Architecture\Support\ShellNamesScan;
use Tests\Architecture\Support\SqlNameReader;
use Tests\Architecture\Support\ToolFieldReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every name the project declares, in PHP, the frontend and shell, follows the name grammar and holds no word of
 * tools/refactoring/naming/forbidden-words.txt. Each fault is "kind name (place): why".
 *
 * @phpstan-type Fact array{0: 'php', 1: mixed}|array{0: 'name', 1: DeclaredName}
 *
 * @extends CodeValidator<Fact>
 */
final readonly class NameGrammarValidator extends CodeValidator
{
    /**
     * The words no name may hold, and the grammar's other word lists.
     */
    private const string FORBIDDEN_WORDS = 'tools/refactoring/naming/forbidden-words.txt';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'name-grammar:6';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return ['*.php', '*.ts', '*.vue', '*.sh'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return array_map(base_path(...), ProjectNameReader::PROJECT_FOLDERS);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/NameGrammar.php'),
            base_path('tests/Architecture/Support/DeclaredNameReader.php'),
            base_path('tests/Architecture/Support/NameVocabulary.php'),
            base_path('tests/Architecture/Support/SqlNameReader.php'),
            base_path('tests/Architecture/Support/ToolFieldReader.php'),
            base_path(self::FORBIDDEN_WORDS),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        return match (pathinfo($file->path, PATHINFO_EXTENSION)) {
            'php' => [...self::phpFactsOf($file), ...self::sqlFactsOf($file), ...self::toolFieldFactsOf($file)],
            'ts', 'vue' => self::namesOf(new FrontendNamesValidator()->collect($file)),
            default => self::namesOf(new ShellNamesScan(base_path())->collect($file)),
        };
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        return $this->faultsWithOwnedWords($facts, []);
    }

    /**
     * Judges names with the words a package may use within its own folder.
     *
     * @param  array<string, list<Fact>>  $facts
     * @param  array<string, list<string>>  $ownedWordFolders
     * @param  array<string, list<string>>  $freedWordFolders
     * @return list<string>
     */
    public function faultsWithOwnedWords(array $facts, array $ownedWordFolders, array $freedWordFolders = []): array
    {
        $phpFacts = [];
        $names = [];

        foreach (array_merge([], ...array_values($facts)) as [$type, $value]) {
            if ($type === 'php') {
                $phpFacts[] = $value;
            } else {
                $names[] = $value;
            }
        }

        array_push($names, ...DeclaredNameReader::withTraitOverrides($phpFacts));

        $vocabulary = NameVocabulary::of($names);
        $forbiddenWords = base_path(self::FORBIDDEN_WORDS);
        $faults = NameGrammar::nameFaults($names, $vocabulary, $forbiddenWords, $ownedWordFolders, $freedWordFolders);

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Rename each name at its source, every rename in one map: php tools/refactor rename --map=<word>:<new '
            .'word>,...; a word a domain owns goes on an allow: line of forbidden-words.txt for that folder.';
    }

    /**
     * The PHP names of the file, kept as facts until the trait overrides of every file are known.
     *
     * @param  ParsedFile  $file
     * @return list<Fact>
     */
    private static function phpFactsOf(ParsedFile $file): array
    {
        $facts = new PhpNamesValidator()->collect($file);

        return array_map(static fn (mixed $fact): array => ['php', $fact], $facts);
    }

    /**
     * The names of the fields the file's tool takes, each as a fact.
     *
     * @param  ParsedFile  $file
     * @return list<Fact>
     */
    private static function toolFieldFactsOf(ParsedFile $file): array
    {
        $path = ProjectNameReader::projectPath($file->path, base_path());

        return self::namesOf(ToolFieldReader::namesIn($path, $file->statements));
    }

    /**
     * The names the file's SQL strings and heredocs declare, each as a fact.
     *
     * @param  ParsedFile  $file
     * @return list<Fact>
     */
    private static function sqlFactsOf(ParsedFile $file): array
    {
        $path = ProjectNameReader::projectPath($file->path, base_path());

        return self::namesOf(SqlNameReader::namesIn($path, $file->statements));
    }

    /**
     * The declared names, each as a fact.
     *
     * @param  list<DeclaredName>  $names
     * @return list<Fact>
     */
    private static function namesOf(array $names): array
    {
        return array_map(static fn (DeclaredName $name): array => ['name', $name], $names);
    }

    // ----------[ Tests ]----------

    /**
     * A part: word standing alone passes, and the same word inside a longer name is found.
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
                        'a part: word alone passes, inside a longer name it is found',
                        ['tests/Fixtures/NameGrammar/Greeter.php'],
                        [
                            'variable $otherGreeting (tests/Fixtures/NameGrammar/Greeter.php:17): holds other (say what it is: '
                                .'new, wrong, outside, second) as part of a longer name',
                        ],
                    ),
                    new FixtureCase(
                        'a test sentence may hold a word refused only in names, and no word refused everywhere',
                        ['tests/Fixtures/NameGrammar/GreeterTest.php'],
                        [
                            'method GreeterTest::test_a_greeting_is_magic() (tests/Fixtures/NameGrammar/GreeterTest.php:14): '
                                .'holds the forbidden magic (poetry: say what it does)',
                        ],
                    ),
                    new FixtureCase(
                        'a type names one thing, and a format the records a find gives',
                        ['tests/Fixtures/NameGrammar/GreetingIds.php', 'tests/Fixtures/NameGrammar/GreetingLabels.php'],
                        [
                            'class GreetingLabels (tests/Fixtures/NameGrammar/GreetingLabels.php:10): a type names one thing: the thing it holds or '
                                .'the role it plays (a validator, a registry), never a plural (labels)',
                        ],
                    ),
                    new FixtureCase(
                        'a field of a tool is a name, though it stands there as text',
                        ['tests/Fixtures/NameGrammar/GreetingTool.php'],
                        [
                            'tool field whose (tests/Fixtures/NameGrammar/GreetingTool.php:21): '
                                .'holds the forbidden whose (say who has it: owner, holder, author)',
                        ],
                    ),
                    new FixtureCase(
                        'an alias, a function and its parameters, and a binding in SQL are names',
                        ['tests/Fixtures/NameGrammar/ShapeQuery.php'],
                        [
                            'function other_nearest (tests/Fixtures/NameGrammar/ShapeQuery.php:17): '
                                .'holds other (say what it is: new, wrong, outside, second) as part of a longer name',
                            'parameter other_shape (tests/Fixtures/NameGrammar/ShapeQuery.php:17): '
                                .'holds other (say what it is: new, wrong, outside, second) as part of a longer name',
                            'parameter other_shape (tests/Fixtures/NameGrammar/ShapeQuery.php:29): '
                                .'holds other (say what it is: new, wrong, outside, second) as part of a longer name',
                            'variable asked (tests/Fixtures/NameGrammar/ShapeQuery.php:17): '
                                .'holds the forbidden asked (vague: say what was requested)',
                            'variable other_count (tests/Fixtures/NameGrammar/ShapeQuery.php:29): '
                                .'holds other (say what it is: new, wrong, outside, second) as part of a longer name',
                            'variable other_total (tests/Fixtures/NameGrammar/ShapeQuery.php:37): '
                                .'holds other (say what it is: new, wrong, outside, second) as part of a longer name',
                        ],
                    ),
                ];
            }
        };
    }
}
