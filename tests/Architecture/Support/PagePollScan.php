<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

final readonly class PagePollScan
{
    /**
     * The poll.
     */
    private const string POLL = '/\busePoll\b|\brouter\s*\.\s*poll\b/';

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

    public function __construct(private string $root) {}

    /** @return list<string> */
    public function findings(): array
    {
        $findings = [];

        foreach (new FrontendFileList($this->root)->paths(['js', 'jsx', 'ts', 'tsx', 'vue']) as $file) {
            if (str_ends_with($file, '.test.ts') || str_ends_with($file, '.test.js')) {
                continue;
            }

            $script = $this->script((string) file_get_contents($file), str_ends_with($file, '.vue'));
            $code = $this->code($script);
            $path = substr($file, strlen($this->root) + 1);

            foreach ($this->offsets($code, $script) as $offset) {
                $line = substr_count(substr($code, 0, $offset), "\n") + 1;

                $findings[] = "{$path}:{$line}";
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * Every scanned file by its path under the root, so a passing file is told apart from one never scanned.
     *
     * @return list<string>
     */
    public function paths(): array
    {
        $paths = [];

        foreach (new FrontendFileList($this->root)->paths(['js', 'jsx', 'ts', 'tsx', 'vue']) as $file) {
            if (! str_ends_with($file, '.test.ts') && ! str_ends_with($file, '.test.js')) {
                $paths[] = substr($file, strlen($this->root) + 1);
            }
        }

        sort($paths);

        return $paths;
    }

    /**
     * The script text of the file, with everything else blanked so every offset stays the same.
     */
    private function script(string $source, bool $isVue): string
    {
        if (! $isVue) {
            return $source;
        }

        preg_match_all('~<script\b[^>]*>(.*?)</script>~s', $source, $scripts, PREG_OFFSET_CAPTURE);

        $script = self::blank($source);

        foreach ($scripts[1] as [$text, $offset]) {
            $script = substr_replace($script, $text, $offset, strlen($text));
        }

        return $script;
    }

    /**
     * @param  string  $source
     * @return string
     */
    private function code(string $source): string
    {
        return (string) preg_replace_callback(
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
        return (string) preg_replace('/[^\n]/', ' ', $text);
    }

    /** @return list<int> */
    private function offsets(string $code, string $script): array
    {
        preg_match_all(self::POLL, $code, $polls, PREG_OFFSET_CAPTURE);
        preg_match_all(self::TIMER, $code, $timers, PREG_OFFSET_CAPTURE);

        $offsets = [
            ...array_column($polls[0], 1),
            ...$this->listenerOffsets($code, $script),
        ];

        foreach ($timers[0] as $index => [$timer, $offset]) {
            $callback = self::argument(substr($code, $offset + strlen($timer)));

            $repeats = $timers[1][$index][0] === 'setInterval'
                || $this->reaches($callback, $code, [self::TIMER], []);

            $reads = $repeats ? [
                self::READ,
                self::LOADER_READ,
            ] : [self::READ];

            if ($this->reaches($callback, $code, $reads, [])) {
                $offsets[] = $offset;
            }
        }

        return $offsets;
    }

    /**
     * Where a focus or visibility listener, or a callback bound to the live connection, reads the server.
     *
     * @param  string  $code
     * @param  string  $script
     * @return list<int>
     */
    private function listenerOffsets(string $code, string $script): array
    {
        preg_match_all(self::LISTENER, $code, $listeners, PREG_OFFSET_CAPTURE);

        $offsets = [];

        foreach ($listeners[0] as [$listener, $offset]) {
            $after = $offset + strlen($listener);
            $event = preg_match('/^\s*["\'`]([\w-]+)/', substr($script, $after), $name) === 1 ? $name[1] : '';
            $isConnection = str_contains($listener, 'bind');

            if (! $isConnection && ! in_array($event, self::PAGE_EVENTS, true)) {
                continue;
            }

            $first = self::argument(substr($code, $after));
            $callback = self::argument(substr($code, $after + strlen($first) + 1));

            if ($this->reaches($callback, $code, [self::READ, self::LOADER_READ], [])) {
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
    private function reaches(string $body, string $code, array $reads, array $seen): bool
    {
        if (array_any($reads, fn (string $read) => preg_match($read, $body) === 1)) {
            return true;
        }

        preg_match_all('/\b([\w$]+)\s*(?=\()/', $body, $calls);

        $names = $calls[1];

        if (preg_match('/^\s*([\w$]+)\s*$/', $body, $callback) === 1) {
            $names[] = $callback[1];
        }

        foreach ($names as $name) {
            if (in_array($name, $seen, true)) {
                continue;
            }

            $function = '/\bfunction\s+'.preg_quote($name, '/').'\s*\([^)]*\)[^{]*\{/';

            if (preg_match($function, $code, $definition, PREG_OFFSET_CAPTURE) !== 1) {
                continue;
            }

            [$opening, $offset] = $definition[0];
            $declared = self::argument(substr($code, $offset + strlen($opening)));

            if ($this->reaches($declared, $code, $reads, [...$seen, $name])) {
                return true;
            }
        }

        return false;
    }
}
