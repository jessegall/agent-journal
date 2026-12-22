<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * Reads the template of a Vue file into its elements. Comments and the values between braces are text, so a < or a > in one
 * never counts as a tag.
 */
final readonly class VueTemplateReader
{
    /**
     * The token.
     */
    private const string TOKEN = '~<!--.*?-->|\{\{.*?\}\}|<(/?)([A-Za-z][\w.:-]*)((?:[^>"\']|"[^"]*"|\'[^\']*\')*+)>~s';

    /**
     * The attribute.
     */
    private const string ATTRIBUTE = '~([^\s=/"\'<>]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'))?~';

    /**
     * The elements that never have content, so no closing tag.
     */
    private const array VOID = [
        'area',
        'br',
        'col',
        'embed',
        'hr',
        'img',
        'input',
        'link',
        'meta',
        'source',
        'track',
        'wbr',
    ];

    /**
     * What stands in the file's own template, blank text left out; empty for a file without one.
     *
     * @param  string  $code
     * @return list<VueElement|VueText>
     */
    public static function contentOf(string $code): array
    {
        return self::templateOf($code)?->content() ?? [];
    }

    /**
     * The file's own template as an element; none for a file without one.
     */
    public static function templateOf(string $code): VueElement|null
    {
        if (preg_match('/^<template\b/m', $code, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return null;
        }

        $start = $match[0][1];
        $end = (int) strrpos($code, '</template>');

        if ($end < $start) {
            return null;
        }

        return self::elementAt($code, $start, $end + strlen('</template>'));
    }

    /**
     * The element whose opening tag starts at the one place and whose closing tag ends at the other.
     */
    private static function elementAt(string $code, int $start, int $end): VueElement|null
    {
        preg_match_all(self::TOKEN, substr($code, 0, $end), $tokens, PREG_SET_ORDER | PREG_OFFSET_CAPTURE, $start);

        $open = [];
        $line = substr_count($code, "\n", 0, $start) + 1;
        $read = $start;

        foreach ($tokens as $token) {
            if (! isset($token[1], $token[2], $token[3])) {
                continue;
            }

            [$written, $offset] = $token[0];
            $line += substr_count($code, "\n", $read, $offset - $read);
            $read = $offset;
            $tokenEnd = $offset + strlen($written);

            if ($token[1][0] === '/') {
                $closed = self::closed($code, $open, $token[2][0], $offset, $tokenEnd);

                if ($closed !== null) {
                    return $closed;
                }

                continue;
            }

            self::addTextBefore($code, $open, $offset);

            $isEmpty = str_ends_with($token[3][0], '/') || in_array($token[2][0], self::VOID, true);

            $opened = [
                'tag' => $token[2][0],
                'attributes' => self::attributesOf($token[3][0], $token[3][1]),
                'children' => [],
                'line' => $line,
                'start' => $offset,
                'openEnd' => $tokenEnd,
                'read' => $tokenEnd,
            ];

            if (! $isEmpty) {
                $open[] = $opened;

                continue;
            }

            if ($open !== []) {
                $last = array_key_last($open);

                $open[$last]['children'][] = self::built($opened, $tokenEnd, $tokenEnd);
                $open[$last]['read'] = $tokenEnd;
            }
        }

        return null;
    }

    /**
     * Closes the last open element of the tag and puts it in the one around it; gives it back when none is around it.
     *
     * @param  string  $code
     * @param  list<array<string, mixed>>  $open
     * @param  string  $tag
     * @param  int  $closeStart
     * @param  int  $end
     * @return VueElement|null
     */
    private static function closed(string $code, array &$open, string $tag, int $closeStart, int $end): VueElement|null
    {
        if (! in_array($tag, array_column($open, 'tag'), true)) {
            return null;
        }

        self::addTextBefore($code, $open, $closeStart);

        do {
            $element = array_pop($open);
            $isWanted = $element['tag'] === $tag;
            $built = self::built($element, $closeStart, $isWanted ? $end : $closeStart);

            if ($open === []) {
                return $built;
            }

            $last = array_key_last($open);

            $open[$last]['children'][] = $built;
            $open[$last]['read'] = $built->end;
        } while (! $isWanted);

        return null;
    }

    /**
     * Puts the text since the last tag in the open element.
     *
     * @param  string  $code
     * @param  list<array<string, mixed>>  $open
     * @param  int  $offset
     */
    private static function addTextBefore(string $code, array &$open, int $offset): void
    {
        $last = array_key_last($open);

        if ($last === null || $open[$last]['read'] >= $offset) {
            return;
        }

        $start = $open[$last]['read'];

        $open[$last]['children'][] = new VueText(substr($code, $start, $offset - $start), $start, $offset);
        $open[$last]['read'] = $offset;
    }

    /**
     * @param  array<string, mixed>  $element
     * @param  int  $closeStart
     * @param  int  $end
     * @return VueElement
     */
    private static function built(array $element, int $closeStart, int $end): VueElement
    {
        return new VueElement(
            $element['tag'],
            $element['attributes'],
            $element['children'],
            $element['line'],
            $element['start'],
            $element['openEnd'],
            $closeStart,
            $end,
        );
    }

    /**
     * @param  string  $written
     * @param  int  $offset
     * @return list<VueAttribute>
     */
    private static function attributesOf(string $written, int $offset): array
    {
        preg_match_all(
            self::ATTRIBUTE,
            $written,
            $matches,
            PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL,
        );

        $attributes = [];

        foreach ($matches as $match) {
            $value = $match[2][0] ?? $match[3][0] ?? null;
            $start = $offset + $match[0][1];

            $attributes[] = new VueAttribute($match[1][0], $value, $start, $start + strlen($match[0][0]));
        }

        return $attributes;
    }
}
