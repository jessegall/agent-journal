<?php

declare(strict_types=1);

namespace App\Engine\Shell\Scripts;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The whole path of a file a shell line names from the folder it runs in.
 */
final readonly class ScriptPath
{
    /**
     * The path from the folder, each step to the same folder or the one above worked out; a whole path stays whole, and
     * without a folder the path is as written.
     *
     * @param  string  $path
     * @param  Option<string>  $folder
     * @return string
     */
    public static function from(string $path, Option $folder = new None()): string
    {
        $isWhole = str_starts_with($path, '/') || str_starts_with($path, '~');
        $relative = $folder->map(static fn (string $start): string => "{$start}/{$path}")->getOrElse($path);
        $whole = $isWhole ? $path : $relative;

        return self::normalised($whole);
    }

    /**
     * Resolves the current and parent folder steps in a path.
     */
    private static function normalised(string $path): string
    {
        $steps = [];

        foreach (explode('/', $path) as $step) {
            if ($step === '..') {
                array_pop($steps);
            } elseif ($step !== '.' && strlen($step) > 0) {
                $steps[] = $step;
            }
        }

        $normalised = implode('/', $steps);

        if (str_starts_with($path, '/')) {
            return "/{$normalised}";
        }

        return $normalised;
    }
}
