<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DeclaredName;
use Tests\Architecture\Support\DeclaredNames;
use Tests\Architecture\Support\NameGrammar;
use Tests\Architecture\Support\NameVocabulary;
use Tests\Architecture\Support\ProjectNames;
use Tests\Architecture\Support\ShellNamesScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every name the project declares, in PHP, the frontend and shell, follows the name grammar and holds no word of
 * tools/refactoring/naming/forbidden-words.txt. Each fault is "kind name (place): why".
 *
 * @phpstan-type Fact array{0: 'php', 1: mixed}|array{0: 'name', 1: DeclaredName}
 *
 * @extends ArchitectureValidator<Fact>
 */
final readonly class NameGrammarValidator extends ArchitectureValidator
{
    /**
     * The words no name may hold, and the grammar's other word lists.
     */
    private const string FORBIDDEN_WORDS = 'tools/refactoring/naming/forbidden-words.txt';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'name-grammar:1';
    }

    public function fileNames(): array
    {
        return ['*.php', '*.ts', '*.vue', '*.sh'];
    }

    public function paths(): array
    {
        return array_map(base_path(...), ProjectNames::PROJECT_FOLDERS);
    }

    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/NameGrammar.php'),
            base_path('tests/Architecture/Support/NameVocabulary.php'),
            base_path(self::FORBIDDEN_WORDS),
        ];
    }

    public function collect(ParsedFile $file): array
    {
        return match (pathinfo($file->path, PATHINFO_EXTENSION)) {
            'php' => self::phpFactsOf($file),
            'ts', 'vue' => self::namesOf(new FrontendNamesValidator()->collect($file)),
            default => self::namesOf(new ShellNamesScan(base_path())->collect($file)),
        };
    }

    public function validate(array $facts): array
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

        array_push($names, ...DeclaredNames::withTraitOverrides($phpFacts));
        $vocabulary = NameVocabulary::of($names);
        $faults = NameGrammar::nameFaults($names, $vocabulary, base_path(self::FORBIDDEN_WORDS));
        sort($faults);

        return $faults;
    }

    public function message(): string
    {
        return 'Rename each name at its source, every rename in one map: php tools/refactor rename --map=<word>:<new '
            .'word>,...; a word a domain owns goes on an allow: line of forbidden-words.txt for that folder.';
    }

    /**
     * The PHP names of the file, kept as facts until the trait overrides of every file are known.
     *
     * @return list<Fact>
     */
    private static function phpFactsOf(ParsedFile $file): array
    {
        $facts = new PhpNamesValidator()->collect($file);

        return array_map(static fn (mixed $fact): array => ['php', $fact], $facts);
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
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a part: word alone passes, inside a longer name it is found',
                        ['tests/Fixtures/NameGrammar/Greeter.php'],
                        [
                            'variable $otherGreeting (Fixtures/NameGrammar/Greeter.php:17): holds other (say what it is: '
                                .'new, wrong, outside, second (owner 72732, 72736)) as part of a longer name',
                        ],
                    ),
                ];
            }
        };
    }
}
