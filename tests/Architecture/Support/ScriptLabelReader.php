<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * Reads the strings a frontend file's script gives to label-like keys, such as { title: 'Rename' }.
 */
final readonly class ScriptLabelReader
{
    /**
     * The script of a Vue file, its text captured.
     */
    private const string SCRIPT = '/<script[^>]*>(.*?)<\/script>/s';

    /**
     * Each string the first script of the source, or the whole source when it has no script tag, gives to a
     * label-like key, by where it starts in the source.
     *
     * @param  string  $source
     * @return array<int, string>
     */
    public static function labelsIn(string $source): array
    {
        $hasScriptTag = preg_match(self::SCRIPT, $source, $match, PREG_OFFSET_CAPTURE) === 1;

        [$code, $offset] = $hasScriptTag ? $match[1] : [
            $source,
            0,
        ];

        $keys = str_replace('-', '', FrontendTextScan::LABEL_KEYS);

        preg_match_all('/\b(?:'.$keys.')\s*:\s*([\'"`])((?:(?!\1).)+)\1/', $code, $found, PREG_OFFSET_CAPTURE);

        $labels = [];

        foreach ($found[2] as [$text, $at]) {
            $labels[$offset + $at] = $text;
        }

        return $labels;
    }
}
