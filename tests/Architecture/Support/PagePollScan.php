<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

final readonly class PagePollScan
{
    private const string POLL = '/\busePoll\b|\brouter\s*\.\s*poll\b/';

    private const string TIMER = '/\b(setInterval|setTimeout)\s*\(/';

    private const string READ = '/\brouter\s*\.\s*(?:reload|visit|get)\s*\(/';

    private const string LOADER_READ = '/\bload\s*\(/';

    public function __construct(private string $root) {}

    /** @return list<string> */
    public function findings(): array
    {
        $findings = [];

        foreach (new FrontendFileList($this->root)->paths(['js', 'jsx', 'ts', 'tsx', 'vue']) as $file) {
            if (str_ends_with($file, '.test.ts') || str_ends_with($file, '.test.js')) {
                continue;
            }

            $source = (string) file_get_contents($file);
            $code = $this->code($source, str_ends_with($file, '.vue'));
            $path = substr($file, strlen($this->root) + 1);

            foreach ($this->offsets($code) as $offset) {
                $line = substr_count(substr($code, 0, $offset), "\n") + 1;
                $findings[] = "{$path}:{$line}";
            }
        }

        sort($findings);

        return $findings;
    }

    private function code(string $source, bool $isVue): string
    {
        if ($isVue) {
            preg_match_all('~<script\b[^>]*>(.*?)</script>~s', $source, $scripts, PREG_OFFSET_CAPTURE);
            $code = self::blank($source);

            foreach ($scripts[1] as [$script, $offset]) {
                $code = substr_replace($code, $script, $offset, strlen($script));
            }

            $source = $code;
        }

        return (string) preg_replace_callback(
            <<<'PATTERN'
            ~//[^\n]*|/\*.*?\*/|"(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*'|`(?:\\.|[^`\\])*`~s
            PATTERN,
            fn (array $match) => self::blank($match[0]),
            $source,
        );
    }

    private static function blank(string $text): string
    {
        return (string) preg_replace('/[^\n]/', ' ', $text);
    }

    /** @return list<int> */
    private function offsets(string $code): array
    {
        preg_match_all(self::POLL, $code, $polls, PREG_OFFSET_CAPTURE);
        preg_match_all(self::TIMER, $code, $timers, PREG_OFFSET_CAPTURE);
        $offsets = array_column($polls[0], 1);

        foreach ($timers[0] as $index => [$timer, $offset]) {
            $callback = self::argument(substr($code, $offset + strlen($timer)));

            $repeats = $timers[1][$index][0] === 'setInterval'
                || $this->reaches($callback, $code, [self::TIMER], []);
            $reads = $repeats ? [self::READ, self::LOADER_READ] : [self::READ];

            if ($this->reaches($callback, $code, $reads, [])) {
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
     * @param  list<string>  $reads
     * @param  list<string>  $seen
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
