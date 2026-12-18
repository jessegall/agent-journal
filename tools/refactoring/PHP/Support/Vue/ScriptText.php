<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

/**
 * Cuts TypeScript at its brackets.
 */
final readonly class ScriptText
{
    /**
     * The pairs.
     */
    private const array PAIRS = [
        '(' => ')',
        '{' => '}',
        '[' => ']',
        '<' => '>',
    ];

    /**
     * The parts of the code between the separators that stand outside every bracket and text, each without the space around it.
     *
     * @param  string  $code
     * @param  string  $separators  one or more characters that each end a part
     * @return list<string>
     */
    public static function split(string $code, string $separators): array
    {
        $sections = [
            [],
        ];

        $depth = 0;

        foreach (self::pieces($code) as $piece) {
            $depth += self::change($piece);

            if ($depth === 0 && strlen($piece) === 1 && str_contains($separators, $piece)) {
                $sections[] = [];
            } else {
                $sections[count($sections) - 1][] = $piece;
            }
        }

        return array_map(self::joined(...), $sections);
    }

    /**
     * The pieces of a part as one text, without the space around it.
     *
     * @param  list<string>  $pieces
     * @return string
     */
    private static function joined(array $pieces): string
    {
        return trim(implode($pieces));
    }

    /**
     * What stands between the bracket at the place and the one that closes it; none when it is never closed.
     */
    public static function within(string $code, int $start): string|null
    {
        $depth = 0;
        $inside = [];

        foreach (self::pieces(substr($code, $start)) as $piece) {
            $depth += self::change($piece);

            if ($depth === 0) {
                return substr(implode($inside), 1);
            }

            $inside[] = $piece;
        }

        return null;
    }

    /**
     * The code as texts, arrows and single characters.
     *
     * @param  string  $code
     * @return list<string>
     */
    private static function pieces(string $code): array
    {
        preg_match_all('~/\*.*?\*/|//[^\n]*|"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|=>|.~s', $code, $pieces);

        return array_values(array_filter($pieces[0], static fn (string $piece): bool => preg_match('~^/[/*]~', $piece) !== 1));
    }

    /**
     * How many brackets deeper the code is after the piece.
     */
    private static function change(string $piece): int
    {
        if (isset(self::PAIRS[$piece])) {
            return 1;
        }

        if (in_array($piece, self::PAIRS, true)) {
            return -1;
        }

        return 0;
    }
}
