<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * Finds comments that point at this project's own journal records, such as a rule, a task, a document section or a
 * user's message by number, which nobody else who opens the code can read. A record named as an example of what the
 * journal shows, such as task 7, is the product speaking and is left alone.
 */
final readonly class JournalReferenceScan
{
    /**
     * The reference.
     */
    private const string REFERENCE = '/\b(?:user|owner)\s+\d{4,}|\b(?:rules?|user messages?|messages?|tasks?|docs?|documents?|reports?|plans?|phases?|questions?|memor(?:y|ies)|decisions?)\s+\d+|\breports? of \d+/i';

    /**
     * The example.
     */
    private const string EXAMPLE = '/such as|like|e\.g\.|example|users name|users refer|how users|labelled|test user|within|named as/i';

    /**
     * The php text tokens.
     */
    private const array PHP_TEXT_TOKENS = [
        T_COMMENT,
        T_DOC_COMMENT,
        T_CONSTANT_ENCAPSED_STRING,
        T_ENCAPSED_AND_WHITESPACE,
    ];

    /**
     * The line comment.
     */
    private const string LINE_COMMENT = '~(?:#|//|<!--|^\s*\*)\s.*~';

    /**
     * Each reference in the file's comments, as path:line.
     *
     * @param  string  $path
     * @param  string  $source
     * @return list<string>
     */
    public static function in(string $path, string $source): array
    {
        $found = [];

        foreach (self::comments($path, $source) as [$line, $comment]) {
            preg_match_all(self::REFERENCE, $comment, $matches, PREG_OFFSET_CAPTURE);

            foreach ($matches[0] as [$text, $offset]) {
                $before = substr($comment, max(0, $offset - 40), min($offset, 40));

                $isExample = preg_match(self::EXAMPLE, $before) === 1 || preg_match("/(?:'s|')\s*$/", $before) === 1;

                if (! $isExample) {
                    $found[] = $path.':'.($line + substr_count($comment, "\n", 0, $offset));
                }
            }
        }

        return $found;
    }

    /**
     * The file's comments, and a PHP file's strings too, each with the line it starts on; a guideline is all text.
     *
     * @param  string  $path
     * @param  string  $source
     * @return list<array{int, string}>
     */
    private static function comments(string $path, string $source): array
    {
        if (str_ends_with($path, '.php')) {
            return self::phpTexts($source);
        }

        if (str_ends_with($path, '.md')) {
            return [
                [
                    1,
                    $source,
                ],
            ];
        }

        $comments = [];

        foreach (explode("\n", $source) as $index => $line) {
            if (preg_match(self::LINE_COMMENT, $line, $match) === 1) {
                $comments[] = [
                    $index + 1,
                    $match[0],
                ];
            }
        }

        return $comments;
    }

    /**
     * The comments and strings of a PHP file, each with the line it starts on.
     *
     * @param  string  $source
     * @return list<array{int, string}>
     */
    private static function phpTexts(string $source): array
    {
        $texts = [];

        foreach (token_get_all($source) as $token) {
            if (is_array($token) && in_array($token[0], self::PHP_TEXT_TOKENS, true)) {
                $texts[] = [
                    $token[2],
                    $token[1],
                ];
            }
        }

        return $texts;
    }
}
