<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Tests\Architecture\Support\FrontendLayout;

/**
 * Renames frontend names as text: a name is replaced as a whole identifier, outside strings and comments, in the file
 * that declares it and in every file that imports from that file.
 */
final class FrontendNameText
{
    /**
     * The left out folders.
     */
    private const array LEFT_OUT_FOLDERS = [
        'generated',
        'actions',
        'routes',
        'wayfinder',
    ];

    /**
     * @var array<string, string>|null the text of each script file by its absolute path
     */
    private array|null $texts = null;

    /**
     * @var array<string, list<string>>|null each file with the files its imports resolve to
     */
    private array|null $imports = null;

    /**
     * @var array<string, string>|null each import alias with the absolute folder it stands for
     */
    private array|null $aliases = null;

    public function __construct(
        private readonly CodebaseTree $tree,
        private readonly string $root,
    ) {}

    /**
     * The new text of every file the renames edit, by its absolute path.
     *
     * @param  list<string>  $renames  lines of "<file>:<line> <old name> <new name>"
     * @return array<string, string>
     */
    public function editedTexts(array $renames): array
    {
        $edited = [];

        foreach ($renames as $line) {
            if (preg_match('/^(\S+):\d+ (\S+) (\S+)$/', $line, $segments) !== 1) {
                continue;
            }

            [, $file, $old, $new] = $segments;
            $declaring = str_starts_with($file, '/') ? $file : "{$this->root}/{$file}";
            $text = $this->writtenTextOf($declaring, $edited);

            if ($text->filter(self::holdsName(?, $declaring, $old))->isEmpty()) {
                fwrite(STDERR, "Refused {$file} {$old}: no declaration of it there\n");

                continue;
            }

            foreach ([
                $declaring,
                ...$this->importersOf($declaring, $old),
            ] as $path) {
                $current = $edited[$path] ?? $this->textOf($path);
                $renamed = self::renamed($current, $path, $old, $new);

                if ($renamed !== $current) {
                    $edited[$path] = $renamed;
                }
            }
        }

        return $edited;
    }

    /**
     * The text of the file as the renames so far left it; none when the file is not there.
     *
     * @param  string  $path
     * @param  array<string, string>  $edited
     * @return Option<string>
     */
    private function writtenTextOf(string $path, array $edited): Option
    {
        if (isset($edited[$path])) {
            return new Some($edited[$path]);
        }

        return $this->tree->textFile($path)->writtenCode();
    }

    /**
     * Whether the text uses the name as an identifier, outside strings and comments.
     */
    private static function holdsName(string $text, string $path, string $name): bool
    {
        return self::renamed($text, $path, $name, $name.'_') !== $text;
    }

    /**
     * The text with each whole identifier of the old name outside strings and comments replaced.
     */
    private static function renamed(string $text, string $path, string $old, string $new): string
    {
        $masked = self::codeOnly($text, str_ends_with($path, '.vue'));
        $pattern = '/(?<![A-Za-z0-9_$])'.preg_quote($old, '/').'(?![A-Za-z0-9_$])/';

        preg_match_all($pattern, $masked, $found, PREG_OFFSET_CAPTURE);

        foreach (array_reverse($found[0]) as [, $offset]) {
            $text = substr_replace($text, $new, $offset, strlen($old));
        }

        return $text;
    }

    /**
     * The files that import the declaring file and use the name.
     *
     * @param  string  $declaring
     * @param  string  $name
     * @return list<string>
     */
    private function importersOf(string $declaring, string $name): array
    {
        $importers = [];

        foreach ($this->importsByFile() as $path => $targets) {
            $holdsName = str_contains($this->textOf($path), $name);

            if ($path !== $declaring && $holdsName && in_array($declaring, $targets, true)) {
                $importers[] = $path;
            }
        }

        return $importers;
    }

    /**
     * @return array<string, list<string>>
     */
    private function importsByFile(): array
    {
        if ($this->imports !== null) {
            return $this->imports;
        }

        $this->imports = [];

        foreach ($this->scriptTexts() as $path => $text) {
            preg_match_all(FrontendLayout::IMPORT, $text, $found);

            $targets = array_map($this->resolved($path, ?), $found[2]);

            $this->imports[$path] = array_values(array_filter($targets));
        }

        return $this->imports;
    }

    /**
     * @param  string  $path
     * @return string
     */
    private function textOf(string $path): string
    {
        return $this->scriptTexts()[$path] ?? $this->tree->textFile($path)->committedCode();
    }

    /**
     * @return array<string, string>
     */
    private function scriptTexts(): array
    {
        if ($this->texts !== null) {
            return $this->texts;
        }

        $this->texts = [];

        foreach ($this->scriptFolders() as $folder) {
            foreach ($this->tree->textFilesUnder($folder, ['*.ts', '*.vue']) as $file) {
                $inside = substr($file->path, strlen($folder) + 1);

                if (! self::isLeftOut($inside)) {
                    $this->texts[$file->path] = $file->committedCode();
                }
            }
        }

        return $this->texts;
    }

    /**
     * @param  string  $inside
     * @return bool
     */
    private static function isLeftOut(string $inside): bool
    {
        return array_intersect(explode('/', $inside), self::LEFT_OUT_FOLDERS) !== [];
    }

    /**
     * The shell's script folder and each owner's, as absolute paths.
     *
     * @return list<string>
     */
    private function scriptFolders(): array
    {
        return array_values(array_unique(array_values($this->aliasFolders())));
    }

    /**
     * Each import alias with the absolute folder it stands for.
     *
     * @return array<string, string>
     */
    private function aliasFolders(): array
    {
        if ($this->aliases !== null) {
            return $this->aliases;
        }

        $shell = "{$this->root}/resources/js";
        $aliases = ['@/' => $shell.'/'];

        foreach ([
            'components',
            'layouts',
            'shared',
        ] as $folder) {
            $aliases["@{$folder}/"] = "{$shell}/{$folder}/";
        }

        foreach (FrontendLayout::ownersOf($this->root) as $key => $folder) {
            $aliases["@domain/{$key}/"] = "{$this->root}/{$folder}/";
        }

        return $this->aliases = $aliases;
    }

    /**
     * The file an import names, through a relative path or an alias; null for a package or a missing file.
     */
    private function resolved(string $file, string $specifier): string|null
    {
        $base = str_starts_with($specifier, '.')
            ? '/'.FrontendLayout::joined(dirname($file), $specifier)
            : $this->unaliased($specifier);

        foreach ($base === null ? [] : [
            $base,
            "{$base}.ts",
            "{$base}.vue",
            "{$base}/index.ts",
        ] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param  string  $specifier
     * @return string|null
     */
    private function unaliased(string $specifier): string|null
    {
        $aliases = array_keys($this->aliasFolders());

        usort($aliases, fn (string $one, string $other) => strlen($other) <=> strlen($one));

        foreach ($aliases as $alias) {
            if (str_starts_with($specifier, $alias)) {
                return rtrim($this->aliasFolders()[$alias], '/').'/'.substr($specifier, strlen($alias));
            }
        }

        return null;
    }

    /**
     * The text with every character of a string or a comment replaced by a space, newlines kept, so a match in it is
     * a use of the name as code. A Vue template is code except its HTML comments.
     */
    private static function codeOnly(string $text, bool $isVue): string
    {
        $template = $isVue ? self::templateRange($text) : null;
        $masked = $text;
        $length = strlen($text);
        $at = 0;
        $braces = [];
        $isInLiteral = false;

        while ($at < $length) {
            if ($template !== null && $at >= $template[0] && $at < $template[1]) {
                $at = self::maskedHtml($text, $masked, $at, $template[1]);

                continue;
            }

            $char = $text[$at];
            $pair = substr($text, $at, 2);

            if (! $isInLiteral && $pair === '//') {
                $at = self::maskedUntil($text, $masked, $at, "\n", false);
            } elseif (! $isInLiteral && $pair === '/*') {
                $at = self::maskedUntil($text, $masked, $at, '*/', true);
            } elseif (! $isInLiteral && ($char === "'" || $char === '"')) {
                $at = self::maskedString($text, $masked, $at);
            } elseif (! $isInLiteral && $char === '`') {
                $isInLiteral = true;

                self::blank($masked, $at, 1);

                $at++;
            } elseif ($isInLiteral && $pair === '${') {
                self::blank($masked, $at, 2);

                $braces[] = 1;

                $isInLiteral = false;
                $at += 2;
            } elseif ($isInLiteral) {
                $step = $char === '\\' ? 2 : 1;
                $isInLiteral = $char !== '`';

                self::blank($masked, $at, $step);

                $at += $step;
            } else {
                [$isInLiteral, $braces] = self::bracesAfter($char, $braces);
                $at++;
            }
        }

        return $masked;
    }

    /**
     * Tracks the braces of a template literal's ${...}: whether the literal goes on, which it does when its closing
     * brace comes, and the braces still open.
     *
     * @param  string  $char
     * @param  list<int>  $braces
     * @return array{bool, list<int>}
     */
    private static function bracesAfter(string $char, array $braces): array
    {
        if ($braces === []) {
            return [
                false,
                $braces,
            ];
        }

        $last = array_key_last($braces);

        $braces[$last] += match ($char) {
            '{' => 1,
            '}' => -1,
            default => 0,
        };

        if ($braces[$last] === 0) {
            array_pop($braces);

            return [
                true,
                $braces,
            ];
        }

        return [
            false,
            $braces,
        ];
    }

    /**
     * The start and end of a Vue file's template block, or null when it has none.
     *
     * @param  string  $text
     * @return array{int, int}|null
     */
    private static function templateRange(string $text): array|null
    {
        $matched = preg_match('/^<template\b.*?^<\/template>/ms', $text, $found, PREG_OFFSET_CAPTURE);

        if ($matched === 1) {
            return [
                $found[0][1],
                $found[0][1] + strlen($found[0][0]),
            ];
        }

        return null;
    }

    /**
     * Masks the HTML comments of a template from a place to its end; returns the place where the scan goes on.
     */
    private static function maskedHtml(string $text, string &$masked, int $at, int $end): int
    {
        $start = strpos($text, '<!--', $at);

        if ($start === false || $start >= $end) {
            return $end;
        }

        $close = strpos($text, '-->', $start);
        $stop = $close === false ? $end : $close + 3;

        self::blank($masked, $start, $stop - $start);

        return $stop;
    }

    /**
     * @param  string  $text
     * @param  string  $masked
     * @param  int  $at
     * @param  string  $end
     * @param  bool  $isIncluded
     * @return int
     */
    private static function maskedUntil(string $text, string &$masked, int $at, string $end, bool $isIncluded): int
    {
        $close = strpos($text, $end, $at);
        $stop = $close === false ? strlen($text) : $close + ($isIncluded ? strlen($end) : 0);

        self::blank($masked, $at, $stop - $at);

        return $stop;
    }

    /**
     * Masks a quoted string that ends at its closing quote or at the end of its line; returns the next place.
     */
    private static function maskedString(string $text, string &$masked, int $at): int
    {
        $quote = $text[$at];
        $length = strlen($text);
        $end = $at + 1;

        while ($end < $length && $text[$end] !== $quote && $text[$end] !== "\n") {
            $end += $text[$end] === '\\' ? 2 : 1;
        }

        $stop = min($end + 1, $length);

        self::blank($masked, $at, $stop - $at);

        return $stop;
    }

    /**
     * @param  string  $masked
     * @param  int  $at
     * @param  int  $length
     * @return void
     */
    private static function blank(string &$masked, int $at, int $length): void
    {
        for ($location = $at; $location < $at + $length && $location < strlen($masked); $location++) {
            if ($masked[$location] !== "\n") {
                $masked[$location] = ' ';
            }
        }
    }
}
