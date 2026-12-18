<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A browser page that polls the server: usePoll, router.poll, and a timer whose callback, or a function it calls,
 * reads from the server, repeating when the timer is setInterval or reaches another timer. Each finding is the line.
 *
 * @extends CodeValidator<string>
 */
final readonly class PagePollValidator extends CodeValidator
{
    /**
     * The poll.
     */
    private const string POLL = '/\busePoll\s*\(|\brouter\s*\.\s*poll\b/';

    /**
     * A poll of one named value.
     */
    private const string POLL_OF_VALUE = '/^usePoll\(\w+, \{ only: \["(\w+)"\] \}/';

    /**
     * The page values no event announces, each with what writes it outside the journal.
     */
    private const array UNANNOUNCED_VALUES = [
        'services' => 'Docker starts and stops the containers',
        'serviceLog' => 'a container prints its log',
        'updateLog' => 'the updater on the host prints its log',
        'updateBar' => 'the updater on the host works on while the journal restarts',
    ];

    /**
     * The timer.
     */
    private const string TIMER = '/\b(setInterval|setTimeout)\s*\(/';

    /**
     * The read.
     */
    private const string READ = '/\brouter\s*\.\s*(?:reload|visit|get)\s*\(/';

    /**
     * The loader read.
     */
    private const string LOADER_READ = '/\bload\s*\(/';

    /**
     * The listener.
     */
    private const string LISTENER = '/\baddEventListener\s*\(|\bconnection\s*\.\s*bind\s*\(/';

    /**
     * The page events.
     */
    private const array PAGE_EVENTS = [
        'focus',
        'visibilitychange',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'page-polls:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.js',
            '*.jsx',
            '*.ts',
            '*.tsx',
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
            base_path('resources/js'),
            base_path('domain'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (str_ends_with($file->path, '.test.ts') || str_ends_with($file->path, '.test.js')) {
            return [];
        }

        $script = self::scriptOf($file->code, str_ends_with($file->path, '.vue'));
        $code = self::codeOf($script);
        $lines = [];

        foreach (self::offsets($code, $script) as $offset) {
            $lines[] = (string) (substr_count(substr($code, 0, $offset), "\n") + 1);
        }

        return $lines;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Let the server tell the page what changed instead of polling for it; a value no event can announce stands in UNANNOUNCED_VALUES.';
    }

    /**
     * The script text of the file, with everything else blanked so every offset stays the same.
     */
    private static function scriptOf(string $source, bool $isVue): string
    {
        if (! $isVue) {
            return $source;
        }

        self::regexMatchAll('~<script\b[^>]*>(.*?)</script>~s', $source, $scripts, PREG_OFFSET_CAPTURE);

        $code = self::blank($source);

        foreach ($scripts[1] as [$script, $offset]) {
            $code = substr_replace($code, $script, $offset, strlen($script));
        }

        return $code;
    }

    /**
     * The script code with every comment and string blanked, so a word inside one never counts.
     */
    private static function codeOf(string $source): string
    {
        return self::regexReplaceCallback(
            <<<'PATTERN'
            ~//[^\n]*|/\*.*?\*/|"(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*'|`(?:\\.|[^`\\])*`~s
            PATTERN,
            fn (array $match) => self::blank($match[0]),
            $source,
        );
    }

    /**
     * @param  string  $text
     * @return string
     */
    private static function blank(string $text): string
    {
        return self::regexReplace('/[^\n]/', ' ', $text);
    }

    /**
     * @param  string  $code
     * @param  string  $script
     * @return list<int>
     */
    private static function offsets(string $code, string $script): array
    {
        self::regexMatchAll(self::POLL, $code, $polls, PREG_OFFSET_CAPTURE);
        self::regexMatchAll(self::TIMER, $code, $timers, PREG_OFFSET_CAPTURE);

        $offsets = [
            ...array_filter(array_column($polls[0], 1), static fn (int $offset): bool => ! self::pollsUnannounced(substr($script, $offset))),
            ...self::listenerOffsets($code, $script),
        ];

        foreach ($timers[0] as $index => [$timer, $offset]) {
            if (self::isDebounce($code, $timers[1][$index][0], $offset)) {
                continue;
            }

            $callback = self::argument(substr($code, $offset + strlen($timer)));

            $repeats = $timers[1][$index][0] === 'setInterval'
                || self::reaches($callback, $code, [self::TIMER], []);

            $reads = $repeats ? [
                self::READ,
                self::LOADER_READ,
            ] : [self::READ];

            if (self::reaches($callback, $code, $reads, [])) {
                $offsets[] = $offset;
            }
        }

        return $offsets;
    }

    /**
     * Whether the call polls a value that no event announces.
     */
    private static function pollsUnannounced(string $call): bool
    {
        return self::regexMatch(self::POLL_OF_VALUE, $call, $value) === 1 && isset(self::UNANNOUNCED_VALUES[$value[1]]);
    }

    /**
     * Whether the timer is a debounce: a setTimeout kept in a variable that clearTimeout drops, so a new keystroke
     * replaces the read waiting instead of repeating it.
     */
    private static function isDebounce(string $code, string $timer, int $offset): bool
    {
        if ($timer !== 'setTimeout' || self::regexMatch('/([\w$.]+)\s*=\s*$/', substr($code, 0, $offset), $kept) !== 1) {
            return false;
        }

        return str_contains($code, 'clearTimeout('.$kept[1].')');
    }

    /**
     * Where a focus or visibility listener, or a callback bound to the live connection, reads the server.
     *
     * @param  string  $code
     * @param  string  $script
     * @return list<int>
     */
    private static function listenerOffsets(string $code, string $script): array
    {
        self::regexMatchAll(self::LISTENER, $code, $listeners, PREG_OFFSET_CAPTURE);

        $offsets = [];

        foreach ($listeners[0] as [$listener, $offset]) {
            $after = $offset + strlen($listener);
            $named = self::regexMatch('/^\s*["\'`]([\w-]+)/', substr($script, $after), $name) === 1;
            $event = $named ? $name[1] : '';
            $isConnection = str_contains($listener, 'bind');

            if (! $isConnection && ! in_array($event, self::PAGE_EVENTS, true)) {
                continue;
            }

            $first = self::argument(substr($code, $after));
            $callback = self::argument(substr($code, $after + strlen($first) + 1));

            if (self::reaches($callback, $code, [self::READ, self::LOADER_READ], [])) {
                $offsets[] = $offset;
            }
        }

        return $offsets;
    }

    /**
     * The first argument or the body at the start of a function.
     */
    private static function argument(string $code): string
    {
        $depth = 0;
        $length = strlen($code);

        for ($offset = 0; $offset < $length; $offset++) {
            $character = $code[$offset];

            if ($depth === 0 && str_contains(',)}]', $character)) {
                return substr($code, 0, $offset);
            }

            $depth += (int) str_contains('({[', $character) - (int) str_contains(')}]', $character);
        }

        return $code;
    }

    /**
     * @param  string  $body
     * @param  string  $code
     * @param  list<string>  $reads
     * @param  list<string>  $seen
     * @return bool
     */
    private static function reaches(string $body, string $code, array $reads, array $seen): bool
    {
        if (array_any($reads, fn (string $read) => self::regexMatch($read, $body) === 1)) {
            return true;
        }

        self::regexMatchAll('/\b([\w$]+)\s*(?=\()/', $body, $calls);

        $names = $calls[1];

        if (self::regexMatch('/^\s*([\w$]+)\s*$/', $body, $callback) === 1) {
            $names[] = $callback[1];
        }

        foreach ($names as $name) {
            if (in_array($name, $seen, true)) {
                continue;
            }

            $quoted = self::regexQuote($name, '/');
            $function = '/\bfunction\s+'.$quoted.'\s*\([^)]*\)[^{]*\{/';

            if (self::regexMatch($function, $code, $definition, PREG_OFFSET_CAPTURE) !== 1) {
                continue;
            }

            [$opening, $offset] = $definition[0];
            $declared = self::argument(substr($code, $offset + strlen($opening)));

            if (self::reaches($declared, $code, $reads, [...$seen, $name])) {
                return true;
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * The rule's own tests.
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
                        'polls and timed page reads are found in core and domains',
                        [
                            'tests/Fixtures/PagePolls',
                        ],
                        [
                            '3',
                            '7',
                            '17',
                            '5',
                            '10',
                        ],
                    ),
                    new FixtureCase(
                        'listeners that reload the page outside its live props are found',
                        [
                            'tests/Fixtures/PagePollListeners',
                        ],
                        [
                            '5',
                            '6',
                            '10',
                        ],
                    ),
                ];
            }

            public function test_browser_pages_do_not_poll_for_server_data(): void
            {
                $root = base_path();

                $folders = [
                    $root.'/resources/js',
                    ...DomainFileReader::pathsMatching($root.'/domain/*/resources/js'),
                ];

                $this->assertNoResults($this->findingsIn($root, $folders));
            }

            public function test_polls_and_timed_page_reads_are_found_in_core_and_domains(): void
            {
                $root = base_path('tests/Fixtures/PagePolls');

                $this->assertSame(
                    [
                        'domain/Notes/resources/js/Notes.vue:3',
                        'domain/Notes/resources/js/Notes.vue:7',
                        'resources/js/Refresh.ts:10',
                        'resources/js/Refresh.ts:17',
                        'resources/js/Refresh.ts:5',
                    ],
                    $this->findingsIn($root, [$root]),
                );
            }

            /**
             * Each poll under the folders as "file:line", the file read from the root.
             *
             * @param  string  $root
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function findingsIn(string $root, array $folders): array
            {
                $findings = [];

                foreach (CodeValidatorRegistry::findingsByFile(PagePollValidator::class, $folders) as $path => $lines) {
                    foreach ($lines as $line) {
                        $findings[] = substr($path, strlen($root) + 1).":{$line}";
                    }
                }

                sort($findings);

                return $findings;
            }
        };
    }
}
