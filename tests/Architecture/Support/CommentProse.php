<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * How a comment is judged, whatever language it is written in: the rules of the word lists, the prose of a comment
 * without its markers, tags and examples, and the comments a marker starts in a script. CommentValidator judges PHP
 * with it and ScriptCommentValidator the other languages.
 */
final class CommentProse
{
    /**
     * The most lines of prose a comment holds.
     */
    private const int MOST_LINES = 3;

    /**
     * The most lines of a rule's or a tool's comment, which says all it finds or changes and which arguments it takes.
     */
    private const int MOST_TOOL_LINES = 12;

    /**
     * The folders of the rules and the tools.
     */
    private const string TOOL_FOLDERS = '#^(tests/Architecture|tools/refactoring)/#';

    /**
     * The samples the check's own test judges, which a scan of the project leaves out.
     */
    public const string SAMPLES = 'tests/Fixtures/Comments';

    /**
     * The files the check never reads: dependencies, generated code and recorded data.
     */
    private const string SKIPPED = '#/(vendor|node_modules|testdata|storage)/|(^|/)resources/js/(generated|actions|routes)/#';

    /**
     * Whether the file, by its path from the project, is one whose comments are judged.
     */
    public static function isChecked(string $path): bool
    {
        return preg_match(self::SKIPPED, $path) !== 1;
    }

    /**
     * Every rule as its kind, its pattern and why: the comment words, then each forbidden word as poetry.
     *
     * @param  string  $commentWords
     * @param  string  $forbiddenWords
     * @return list<array{string, string, string}>
     */
    public static function rulesFrom(string $commentWords, string $forbiddenWords): array
    {
        $rules = [];

        foreach (self::ruleLines($commentWords) as $line) {
            [$type, $words, $why] = explode("\t", $line);

            $rules[] = [$type, self::rulePattern($words), $why];
        }

        foreach (self::ruleLines($forbiddenWords) as $line) {
            [$word, $why] = explode("\t", $line) + [1 => ''];

            // A word with the prefix before its colon (name: or a forbidden-word kind) is refused in names only, and an allow: line only frees one; prose keeps them.
            if (! str_starts_with($word, 'verb:') && ! str_starts_with($word, 'name:') && ! str_starts_with($word, 'allow:')) {
                $rules[] = ['poetry', '/(?<![\w-])'.preg_quote($word, '/').'(?![\w-])/i', $why];
            }
        }

        return $rules;
    }

    /**
     * The faults of one comment's prose lines; a word in quotes, backticks or a placeholder such as <Model> is named, not
     * used, and is left alone.
     *
     * @param  string  $path
     * @param  list<string>  $prose
     * @param  list<array{string, string, string}>  $rules
     * @return list<string>
     */
    public static function faultsOf(string $path, array $prose, array $rules): array
    {
        $text = (string) preg_replace('/`[^`]*`|"[^"]*"|\'[^\'\s][^\']*\'|<\w+>/', '', implode(' ', $prose));
        $faults = [];

        foreach ($rules as [$type, $pattern, $why]) {
            if (preg_match($pattern, $text, $match) === 1) {
                $faults[] = "{$type} \"{$match[0]}\": {$why}";
            }
        }

        $mostLines = preg_match(self::TOOL_FOLDERS, $path) === 1 ? self::MOST_TOOL_LINES : self::MOST_LINES;

        if (count($prose) > $mostLines) {
            $faults[] = 'long: '.count($prose).' lines of prose, at most '.$mostLines
                .': say less, or move it to a document';
        }

        return $faults;
    }

    /**
     * The faults without those about one of the words.
     *
     * @param  list<string>  $faults
     * @param  list<string>  $words
     * @return list<string>
     */
    public static function faultsBesides(array $faults, array $words): array
    {
        $marks = array_map(static fn (string $word): string => "poetry \"{$word}\":", $words);

        return array_values(array_filter($faults, static fn (string $fault): bool => ! array_any(
            $marks,
            static fn (string $mark): bool => str_contains(strtolower($fault), $mark),
        )));
    }

    /**
     * The lines of a block comment without their markers and the one space after them, so an indented example stays
     * indented; a line with no marker loses its leading spaces.
     *
     * @param  string  $block
     * @return list<string>
     */
    public static function blockLines(string $block): array
    {
        return array_map(self::unmarked(...), explode("\n", $block));
    }

    /**
     * The prose lines of a comment: blank lines, tag lines with the lines that go on from them up to the next blank
     * line, directives and code examples left out.
     *
     * @param  list<string>  $lines
     * @return list<string>
     */
    public static function prose(array $lines): array
    {
        $prose = [];
        $isExample = false;
        $isInTag = false;

        foreach ($lines as $line) {
            if (str_starts_with($line, '```')) {
                $isExample = ! $isExample;

                continue;
            }

            $isTag = preg_match('#^(@|go:|nolint|phpcs|phpstan-|psalm-|eslint|ts-|prettier|shellcheck|<|\$ |php |sh |journal )#', $line) === 1;
            $isInTag = $line !== '' && ($isTag || $isInTag);

            if (! $isExample && ! $isInTag && $line !== '' && preg_match('#^\s{2,}#', $line) !== 1) {
                $prose[] = $line;
            }
        }

        return $prose;
    }

    /**
     * Comments that start with a marker, a run of consecutive lines being one comment; with blocks, /* *\/ too.
     *
     * @param  string  $source
     * @param  string  $marker
     * @param  bool  $hasBlocks
     * @return list<array{int, list<string>}> each comment's first line and its prose
     */
    public static function markedComments(string $source, string $marker, bool $hasBlocks): array
    {
        $comments = [];
        $run = [];
        $runStart = 0;
        $block = null;
        $blockStart = 0;

        foreach (explode("\n", $source) as $index => $line) {
            $trimmed = trim($line);

            if ($block !== null) {
                $block[] = $line;

                if (str_contains($trimmed, '*/')) {
                    $comments[] = [$blockStart, self::prose(self::blockLines(implode("\n", $block)))];

                    $block = null;
                }

                continue;
            }

            if ($hasBlocks && str_starts_with($trimmed, '/*')) {
                if ($run !== []) {
                    $comments[] = [$runStart, self::prose($run)];

                    $run = [];
                }

                $block = [$line];
                $blockStart = $index + 1;

                if (str_contains(substr($trimmed, 2), '*/')) {
                    $comments[] = [$blockStart, self::prose(self::blockLines($line))];

                    $block = null;
                }

                continue;
            }

            if (str_starts_with($trimmed, $marker) && ! str_starts_with($trimmed, '#!')) {
                $runStart = $run === [] ? $index + 1 : $runStart;

                $run[] = trim(substr($trimmed, strlen($marker)));

                continue;
            }

            if ($run !== []) {
                $comments[] = [$runStart, self::prose($run)];

                $run = [];
            }
        }

        if ($run !== []) {
            $comments[] = [$runStart, self::prose($run)];
        }

        return $comments;
    }

    /**
     * The pattern of a rule's words, whole words matched case-blind; words starting with ^ only open a sentence.
     */
    private static function rulePattern(string $words): string
    {
        if (str_starts_with($words, '^')) {
            return '/(?:^|[.!?:]\s+)'.preg_quote(substr($words, 1), '/').'(?![\w-])/';
        }

        return '/(?<![\w-])'.preg_quote($words, '/').'(?![\w-])/i';
    }

    /**
     * @param  string  $text
     * @return list<string>
     */
    private static function ruleLines(string $text): array
    {
        return array_values(array_filter(
            explode("\n", $text),
            static fn (string $line) => $line !== '' && ! str_starts_with($line, '#'),
        ));
    }

    /**
     * @param  string  $line
     * @return string
     */
    private static function unmarked(string $line): string
    {
        $withoutEnd = str_replace('*/', '', $line);

        return rtrim((string) preg_replace('#^\s*(?:(?:/\*\*?|\*(?!/)) ?)?#', '', $withoutEnd));
    }
}
