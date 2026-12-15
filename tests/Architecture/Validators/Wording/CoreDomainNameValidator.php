<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Illuminate\Support\Str;
use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Core that holds something named after one domain: a folder or a header named after it in a string, a value of it that every page
 * is sent, or a file of the shell made for it. That belongs to the domain, which adds it from its own class. A
 * word core uses for its own concepts stays free in every other sentence. Each fault is "path:line<TAB>the name".
 *
 * @extends CodeValidator<array{domain: string}|array{location: string, word: string, name: string}>
 */
final readonly class CoreDomainNameValidator extends CodeValidator
{
    /**
     * The class of a domain that is not core, with its name as the first group.
     */
    private const string DOMAIN_CLASS = '#/domain/(?!Core/)([A-Z]\w*)/src/\1Domain\.php$#';

    /**
     * A folder in a string, such as "chats/, and a header of a request, each with its name as the first group.
     */
    private const string NAME_IN_STRING = '/["\'`](?:X-Journal-([A-Z][a-z]+)\b|([a-z]+)\/(?=[{$]))/';

    /**
     * The values every page is sent.
     */
    private const string APP_CONTEXT = 'AppContextData.php';

    /**
     * A value of the app context: the first word of its name as the first group.
     */
    private const string CONTEXT_VALUE = '/^\s*public (?:readonly )?[\w|\\\\?<>]+ \$([a-z]+)/';

    /**
     * A file of the shell that every page stands in, with the first word of its name as the first group.
     */
    private const string SHELL_FILE = '#/resources/js/(?:composables|layouts|components/shell)/(?:use)?([A-Z][a-z]+)\w*\.(?:ts|vue)$#';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'core-domain-name:1';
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
            base_path('resources/js'),
            ...self::domainCode(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (self::regexMatch(self::DOMAIN_CLASS, $file->path, $found) === 1) {
            return [
                [
                    'domain' => $found[1],
                ],
            ];
        }

        if (! self::isCore($file->path)) {
            return [];
        }

        $relative = ltrim(Str::after($file->path, base_path()), '/');

        return [
            ...self::shellFileOf($file->path, $relative),
            ...self::namesIn($file, $relative),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $domains = [];

        foreach ($all as $fact) {
            if (isset($fact['domain'])) {
                $domains[] = Str::lower(Str::singular($fact['domain']));
            }
        }

        $names = array_filter(
            $all,
            static fn (array $fact): bool => isset($fact['word']) && in_array(Str::lower(Str::singular($fact['word'])), $domains, true),
        );

        return array_values(array_map(static fn (array $name): string => "{$name['location']}\t{$name['name']}", $names));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Core holds nothing named after a domain: let the domain add it from its own class, as a page extension, a listener or '
            .'a folder of its own.';
    }

    /**
     * Whether the file is core: app, the shared frontend or a core domain, without what a generator writes and tests.
     */
    private static function isCore(string $path): bool
    {
        $isDomain = self::regexMatch('#/domain/(?!Core/)#', $path) === 1;
        $isLeftOut = self::regexMatch('#/(?:generated|routes|actions|wayfinder|Testing|testing|Scenario)/|\.(?:test|fixture)\.ts$#', $path) === 1;

        return ! $isDomain && ! $isLeftOut;
    }

    /**
     * The file itself, when it is a file of the shell.
     *
     * @param  string  $path
     * @param  string  $relative
     * @return list<array{location: string, word: string, name: string}>
     */
    private static function shellFileOf(string $path, string $relative): array
    {
        if (self::regexMatch(self::SHELL_FILE, $path, $found) !== 1) {
            return [];
        }

        return [
            [
                'location' => "{$relative}:1",
                'word' => $found[1],
                'name' => basename($path),
            ],
        ];
    }

    /**
     * The folders and headers in the file's strings, and the values it sends every page.
     *
     * @param  ParsedFile  $file
     * @param  string  $relative
     * @return list<array{location: string, word: string, name: string}>
     */
    private static function namesIn(ParsedFile $file, string $relative): array
    {
        $isAppContext = basename($file->path) === self::APP_CONTEXT;
        $names = [];

        foreach (explode("\n", $file->code) as $index => $line) {
            $location = $relative.':'.($index + 1);

            if (self::regexMatch(self::NAME_IN_STRING, $line, $found) === 1) {
                $names[] = [
                    'location' => $location,
                    'word' => $found[1] ?: $found[2],
                    'name' => trim($found[0], '"\'`'),
                ];
            }

            if ($isAppContext && self::regexMatch(self::CONTEXT_VALUE, $line, $found) === 1) {
                $names[] = [
                    'location' => $location,
                    'word' => $found[1],
                    'name' => "\${$found[1]}",
                ];
            }
        }

        return $names;
    }

    // ----------[ Tests ]----------

    /**
     * A folder, a header, a value for every page and a file of the shell of a domain are found.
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
                        'a folder, a header, a value of the app context and a shell file of a domain are found; its word in a sentence or a label is not',
                        [
                            'tests/Fixtures/CoreDomainNames',
                        ],
                        [
                            "tests/Fixtures/CoreDomainNames/app/AppContextData.php:9\t\$shelves",
                            "tests/Fixtures/CoreDomainNames/app/FolderReader.php:19\tshelves/",
                            "tests/Fixtures/CoreDomainNames/resources/js/composables/useShelf.ts:1\tuseShelf.ts",
                            "tests/Fixtures/CoreDomainNames/resources/js/composables/useShelf.ts:1\tX-Journal-Shelf",
                        ],
                    ),
                ];
            }
        };
    }
}
