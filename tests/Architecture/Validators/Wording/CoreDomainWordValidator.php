<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Core never names a domain built on other domains: no name of a domain outside domain/Core whose class
 * requires another, singular or plural, in a core file's name, code, comment or string. Words core uses for its own concepts are left
 * out. Each fault is "path:line<TAB>word<TAB>the line".
 *
 * @extends CodeValidator<string>
 */
final readonly class CoreDomainWordValidator extends CodeValidator
{
    /**
     * Words of a domain that are also core's own concepts: memory as a machine's memory and rule as a validation rule
     * are programming terms.
     */
    private const array CORE_WORDS = [
        'actor',
        'agent',
        'instruction',
        'message',
        'script',
        'document',
        'terminal',
        'project',
        'memory',
        'rule',
        'skill',
    ];

    /**
     * Names core takes from PHP, the framework or a program, which it cannot rename.
     */
    private const array OUTSIDE_NAMES = [
        'memory_limit',
        'Illuminate\Validation\Rule',
        'function rules()',
        "'Task' =>",
        'background_tasks',
        'background task',
        'task-notification',
        'TASK_NOTIFICATION',
        'auto-fill',
        'task_name',
    ];

    /**
     * A domain class that requires at least one domain.
     */
    private const string REQUIRES_A_DOMAIN = '/new DependencyDeclaration\(\s*required: \[[^\]]*::class/s';

    /**
     * The fixture's domain folder, read beside the project's.
     */
    private const string FIXTURE_DOMAINS = 'tests/Fixtures/CoreDomainWords/domain';

    /**
     * The frontend folders written by generators, and the scenario driver's recording of an agent program's protocol.
     */
    private const string GENERATED = '#/resources/js/(generated|routes|actions|wayfinder|types)/|/app/Drivers/Scenario/resources/#';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'core-domain-word:6:'.sha1(implode(',', $this->words()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.php',
            '*.ts',
            '*.vue',
            '*.sh',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('app'),
            base_path('resources/js/components'),
            base_path('resources/js/layouts'),
            base_path('resources/js/shared'),
            base_path('resources/js/framework'),
            base_path('resources/js/composables'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (self::regexMatch(self::GENERATED, $file->path) === 1) {
            return [];
        }

        $words = array_flip($this->words());
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $faults = [];

        foreach (self::wordsOf($relative) as $word) {
            if (isset($words[$word])) {
                $faults[] = "{$relative}:1\t{$word}\tthe file name";
            }
        }

        foreach (explode("\n", $file->code) as $index => $line) {
            $lineNumber = $index + 1;
            $kept = str_replace(self::OUTSIDE_NAMES, '', $line);

            foreach (array_unique(self::wordsOf($kept)) as $word) {
                if (isset($words[$word])) {
                    $faults[] = "{$relative}:{$lineNumber}\t{$word}\t".trim($line);
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Core never mentions a domain: rename the name, or write the comment, string or example without the '
            .'domain word.';
    }

    /**
     * The names of the domains built on other domains, lowercase, singular and plural: each domain folder whose domain
     * class requires another domain, less core's own words.
     *
     * @return list<string>
     */
    private function words(): array
    {
        $classes = [
            ...ParsedFile::filesMatching(base_path('domain/*/src/*Domain.php')),
            ...ParsedFile::filesMatching(base_path(self::FIXTURE_DOMAINS.'/*/src/*Domain.php')),
        ];

        $words = [];

        foreach (array_filter($classes, self::isOutsideCore(...)) as $class) {
            $requiresOthers = self::regexMatch(self::REQUIRES_A_DOMAIN, ParsedFile::textOf($class)) === 1;

            if ($requiresOthers) {
                $word = strtolower(basename(dirname($class, 2)));

                array_push($words, $word, self::pluralOf($word), self::singularOf($word));
            }
        }

        $coreWords = [
            ...self::CORE_WORDS,
            ...array_map(self::pluralOf(...), self::CORE_WORDS),
        ];

        return array_values(array_unique(array_diff($words, $coreWords)));
    }

    /**
     * Whether the domain class lies outside domain/Core, whose domains core may name.
     */
    private static function isOutsideCore(string $class): bool
    {
        return ! str_contains($class, '/domain/Core/');
    }

    /**
     * The words of a text, lowercase: split at every character that is not a letter and before every capital letter
     * that starts a word, with each run of words that a model's name joins kept together as well.
     *
     * @param  string  $text
     * @return list<string>
     */
    private static function wordsOf(string $text): array
    {
        $spaced = self::regexReplace('/([a-z])([A-Z])/', '$1 $2', $text);
        $segments = self::regexSplit('/[^A-Za-z]+/', $spaced, -1, PREG_SPLIT_NO_EMPTY);
        $words = array_map(strtolower(...), $segments);
        $joined = [];

        foreach (array_keys($words) as $index) {
            $next = $words[$index + 1] ?? '';

            $joined[] = $words[$index].$next;
        }

        return [
            ...$words,
            ...$joined,
        ];
    }

    /**
     * The plural of a lowercase noun.
     */
    private static function pluralOf(string $word): string
    {
        return match (true) {
            str_ends_with($word, 'y') => substr($word, 0, -1).'ies',
            str_ends_with($word, 's'), str_ends_with($word, 'x'), str_ends_with($word, 'ch') => $word.'es',
            default => $word.'s',
        };
    }

    /**
     * The singular of a lowercase noun, the word itself when it is not plural.
     */
    private static function singularOf(string $word): string
    {
        return match (true) {
            str_ends_with($word, 'ies') => substr($word, 0, -3).'y',
            str_ends_with($word, 'xes') => substr($word, 0, -2),
            str_ends_with($word, 's') && ! str_ends_with($word, 'ss') => substr($word, 0, -1),
            default => $word,
        };
    }

    // ----------[ Tests ]----------

    /**
     * Core names no domain word in a file name, code, comment or string.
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
                        'the name of a domain built on another is found in a file name, a name and a comment, and a root domain is not',
                        [
                            'tests/Fixtures/CoreDomainWords/app',
                        ],
                        [
                            "tests/Fixtures/CoreDomainWords/app/ZebraCounter.php:1\tzebra\tthe file name",
                            "tests/Fixtures/CoreDomainWords/app/ZebraCounter.php:8\tzebras\t* Counts what an agent stored, such as the zebras beside the giraffes.",
                            "tests/Fixtures/CoreDomainWords/app/ZebraCounter.php:12\tzebra\tpublic function zebraCount(): string",
                        ],
                    ),
                ];
            }
        };
    }
}
