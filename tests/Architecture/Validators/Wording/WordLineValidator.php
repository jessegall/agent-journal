<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The lines of a file that match a pattern a project rule forbids, in code or in text, generated files left out. A
 * rule of the project extends it with its own pattern, folders and exemptions; a fixture test builds it directly.
 * Each fault is "line<TAB>text of the line"; the findings are the `path:line` locations.
 *
 * @extends CodeValidator<string>
 */
readonly class WordLineValidator extends CodeValidator
{
    /**
     * The user is never a human, a person or people, in a name or in a text. Personal, as in a personal desk,
     * impersonate and the grammar term third person pass.
     */
    public const string USER_WORDS = '/(?<![A-Za-z])(?<!third-)(?<!third )(person|people|human)(?!al)'
        .'|(?<!Third)(Person|People|Human)(?!al)|PERSON(?!AL)|PEOPLE|HUMAN/';

    /**
     * The file names of code: PHP, TypeScript and Vue.
     */
    public const array CODE_FILES = [
        '*.php',
        '*.ts',
        '*.vue',
    ];

    /**
     * Generated code, which no rule of words reads.
     */
    public const array GENERATED = [
        '/resources/js/generated/',
        '/resources/js/actions/',
        '/resources/js/routes/',
        '/Models/Concerns/Api/',
    ];

    /**
     * What is not the project's own writing: installed or built files, recordings of a driver, the reviewed name
     * list, texts kept from version 5, and the files that state or show the forbidden words themselves.
     */
    public const array NOT_PROJECT = [
        '/vendor/',
        '/node_modules/',
        '/bootstrap/cache/',
        '/tools/refactoring/naming/',
        '/resources/recordings/',
        '/tests/Fixtures/UserWords/',
        '/tests/Architecture/UserWordTest.php',
        '/tests/Architecture/Validators/Wording/WordLineValidator.php',
        '/tests/Architecture/FrozenModelWrites/',
        '/tests/Architecture/Validators/Wording/UserWordValidator.php',
        '/Models/Concerns/Api/',
    ];

    /**
     * The names of the files the project writes beside its code: texts, scripts, settings and Docker files.
     */
    public const array PROJECT_FILES = [
        '*.php',
        '*.ts',
        '*.vue',
        '*.js',
        '*.md',
        '*.html',
        '*.sh',
        '*.json',
        '*.yaml',
        '*.yml',
        '*.css',
        '*.toml',
        '*.example',
        'Dockerfile',
        'Caddyfile',
    ];

    /**
     * @param  string  $pattern
     * @param  non-empty-list<string>  $names  the base names of the files read
     * @param  list<string>  $skipped  parts of a path whose files are left out
     * @param  list<string>  $exemptFiles  paths from the project whose lines are all allowed
     * @param  string|null  $exemptLine  a pattern of a line that is allowed
     */
    public function __construct(
        private string $pattern,
        private array $names = self::CODE_FILES,
        private array $skipped = self::GENERATED,
        private array $exemptFiles = [],
        private string|null $exemptLine = null,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        $settings = [
            $this->pattern,
            $this->names,
            $this->skipped,
            $this->exemptFiles,
            $this->exemptLine,
        ];

        return 'word-lines:1:'.hash('sha1', serialize($settings));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return $this->names;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen(base_path()) + 1);

        if ($this->isLeftOut($file->path, $relative)) {
            return [];
        }

        $faults = [];

        foreach (explode("\n", $file->code) as $index => $line) {
            if (self::regexMatch($this->pattern, $line) === 1 && ! $this->isExempt($line)) {
                $faults[] = ($index + 1)."\t".$line;
            }
        }

        return $faults;
    }

    /**
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        return self::locationsOf($facts);
    }

    /**
     * The faults of each file as one sorted `path:line` list.
     *
     * @param  array<string, list<string>>  $findings
     * @return list<string>
     */
    public static function locationsOf(array $findings): array
    {
        $locations = [];

        foreach ($findings as $path => $faults) {
            foreach ($faults as $fault) {
                $locations[] = $path.':'.explode("\t", $fault)[0];
            }
        }

        sort($locations);

        return $locations;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Replace each forbidden word on the lines named.';
    }

    /**
     * @param  string  $path
     * @param  string  $relative
     * @return bool
     */
    private function isLeftOut(string $path, string $relative): bool
    {
        $isSkipped = array_any($this->skipped, fn (string $piece) => str_contains($path, $piece));

        return $isSkipped || in_array($relative, $this->exemptFiles, true);
    }

    /**
     * @param  string  $line
     * @return bool
     */
    private function isExempt(string $line): bool
    {
        return $this->exemptLine !== null && self::regexMatch($this->exemptLine, $line) === 1;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                    new FixtureCase('a line saying person is found and one saying user and personal passes', [
                        'tests/Fixtures/UserWords',
                        'tests/Fixtures/UserWords/SaysPerson.php',
                    ], [
                        'tests/Fixtures/UserWords/SaysPerson.php:10',
                        'tests/Fixtures/UserWords/SaysPerson.php:8',
                    ], configuredValidator: new WordLineValidator('/(?<![A-Za-z])(?<!third-)(?<!third )(person|people|human)(?!al)|(?<!Third)(Person|People|Human)(?!al)|PERSON(?!AL)|PEOPLE|HUMAN/')),
                ];
            }
        };
    }
}
