<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * Finds the texts a user reads in the browser code: a .vue template's text and label-like attributes, and the strings a
 * script gives to label-like keys. ScreenTextValidator and php tools/refactor accept-screen-texts reviews them, and PageTextsTest keeps them out of
 * pages and layouts.
 */
final class FrontendTextScan
{
    /**
     * A word of two letters or more that no digit or letter touches, which drawing data such as M2.5 2.5h4 never holds.
     */
    public const string WHOLE_WORD = '/(?<![\p{L}\d.])\p{L}{2,}(?![\p{L}\d])/u';

    /**
     * The attributes and script keys whose value a user reads.
     */
    public const string LABEL_KEYS = 'title|label|placeholder|aria-label|alt|description|heading|hint|aside|message|summary|empty-text|confirm-label|text|send-label|confirmation|guided-way';

    /**
     * The static text between a template's tags and the static values of its label-like attributes.
     *
     * @param  string  $path
     * @return list<ScreenText>
     */
    public static function inTemplate(string $path): array
    {
        $source = (string) file_get_contents($path);

        if (preg_match('/<template>(.*)<\/template>/s', $source, $template, PREG_OFFSET_CAPTURE) !== 1) {
            return [];
        }

        [$markup, $offset] = $template[1];
        $texts = [];

        preg_match_all('/>([^<>]+)</', $markup, $between, PREG_OFFSET_CAPTURE);

        foreach ($between[1] as [$text, $at]) {
            $texts[] = self::textAt($text, $path, $source, $offset + $at);
        }

        $attributePattern = '/\s:?(?:'.self::LABEL_KEYS.')="(?:\'([^\'"]+)\'|([^"{}]+))"/';

        preg_match_all($attributePattern, $markup, $attributes, PREG_OFFSET_CAPTURE);

        foreach ($attributes[0] as $index => [, $at]) {
            $quoted = $attributes[1][$index][0];
            $value = $quoted !== '' ? $quoted : $attributes[2][$index][0];
            $isBound = str_starts_with(ltrim($attributes[0][$index][0]), ':');

            $texts[] = $isBound && $quoted === '' ? null : self::textAt($value, $path, $source, $offset + $at);
        }

        return array_values(array_filter($texts));
    }

    /**
     * A string a script gives to a label-like key, such as { title: 'Rename' }.
     *
     * @param  string  $path
     * @return list<ScreenText>
     */
    public static function inScript(string $path): array
    {
        $source = (string) file_get_contents($path);
        $hasScriptTag = preg_match('/<script[^>]*>(.*?)<\/script>/s', $source, $match, PREG_OFFSET_CAPTURE) === 1;

        [$code, $offset] = $hasScriptTag ? $match[1] : [
            $source,
            0,
        ];

        $keys = str_replace('-', '', self::LABEL_KEYS);

        preg_match_all('/\b(?:'.$keys.')\s*:\s*([\'"`])((?:(?!\1).)+)\1/', $code, $found, PREG_OFFSET_CAPTURE);

        $texts = [];

        foreach ($found[2] as [$text, $at]) {
            $texts[] = self::textAt($text, $path, $source, $offset + $at);
        }

        return array_values(array_filter($texts));
    }

    /**
     * Whether the text holds words a user reads, not only an expression, a code name or a single character.
     */
    public static function isReadable(string $text): bool
    {
        $words = trim((string) preg_replace('/\{\{.*?\}\}/s', '', $text));

        if (preg_match(self::WHOLE_WORD, $words) !== 1) {
            return false;
        }

        return str_contains($words, ' ') || preg_match('/[._\/:()=]|^[a-z]+[A-Z]|^[a-z]+-[a-z-]+$/', $words) !== 1;
    }

    /**
     * @param  string  $text
     * @return string
     */
    public static function oneLine(string $text): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    /**
     * @param  string  $text
     * @param  string  $path
     * @param  string  $source
     * @param  int  $offset
     * @return ScreenText|null
     */
    private static function textAt(string $text, string $path, string $source, int $offset): ScreenText|null
    {
        $leading = strlen($text) - strlen(ltrim($text));
        $line = substr_count(substr($source, 0, $offset + $leading), "\n") + 1;

        if (self::isReadable($text)) {
            return new ScreenText(self::oneLine($text), $path, $line);
        }

        return null;
    }
}
