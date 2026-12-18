<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Support\ScanCache\ParsedFile;

/**
 * Reads the scripts of a frontend file: each script block of a Vue file, or the whole of any other file.
 */
final readonly class ScriptBlockReader
{
    /**
     * A script block of a Vue file, its text captured.
     */
    private const string SCRIPT_BLOCK = '~<script\b[^>]*>(.*?)</script>~s';

    /**
     * The text of each script of the file and where it starts in the file.
     *
     * @param  ParsedFile  $file
     * @return list<array{string, int}>
     */
    public static function scriptsOf(ParsedFile $file): array
    {
        if (! str_ends_with($file->path, '.vue')) {
            return [
                [
                    $file->code,
                    0,
                ],
            ];
        }

        preg_match_all(self::SCRIPT_BLOCK, $file->code, $blocks, PREG_OFFSET_CAPTURE);

        return array_values(array_map(self::scriptOf(...), $blocks[1]));
    }

    /**
     * The text of a captured script block and where it starts.
     *
     * @param  array{0: string, 1: int}  $block
     * @return array{string, int}
     */
    private static function scriptOf(array $block): array
    {
        return [
            (string) $block[0],
            (int) $block[1],
        ];
    }
}
