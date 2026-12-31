<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use Illuminate\Support\Str;

/**
 * Reads which files of the journal outside its folder an image takes along: its Dockerfile names each on a line
 * `# Shares: <path>`, and the build finds it under `shared/`.
 */
final readonly class SharedBuildFiles
{
    private const string LINE = '# Shares: ';

    private const string FOLDER = 'shared/';

    /**
     * The path of each file on disk, by its path in the build; empty when the image shares none.
     *
     * @param  string  $dockerfile  the text of the image's Dockerfile
     * @return array<string, string>
     */
    public static function namedIn(string $dockerfile): array
    {
        $shared = [];

        foreach (explode("\n", $dockerfile) as $line) {
            if (! Str::startsWith($line, self::LINE)) {
                continue;
            }

            $path = trim(Str::after($line, self::LINE));

            $shared[self::FOLDER.$path] = base_path($path);
        }

        return $shared;
    }
}
