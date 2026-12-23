<?php

declare(strict_types=1);

namespace App\Engine\Shell\Scripts;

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
     * @param  Option<string>  $folder
     * @param  string  $path
     * @return string
     */
    public static function from(Option $folder, string $path): string
    {
        $isWhole = str_starts_with($path, '/') || str_starts_with($path, '~');
        $whole = $isWhole ? $path : $folder->map(static fn (string $start): string => "{$start}/{$path}")->getOrElse($path);
        $steps = [];

        foreach (explode('/', $whole) as $step) {
            if ($step === '..') {
                array_pop($steps);
            } elseif ($step !== '.' && $step !== '') {
                $steps[] = $step;
            }
        }

        return (str_starts_with($whole, '/') ? '/' : '').implode('/', $steps);
    }
}
