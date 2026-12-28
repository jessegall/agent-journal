<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Reads the paths a front door names and matches addresses against them as Caddy does.
 */
trait MatchesCaddyPaths
{
    /**
     * The paths one matcher of the file names.
     *
     * @param  string  $file
     * @param  string  $matcher
     * @return list<string>
     */
    private function pathsOf(string $file, string $matcher): array
    {
        $line = Str::match("/@{$matcher}\\b.*?path (.+?)\$/ms", File::get(base_path($file)));

        return explode(' ', trim($line));
    }

    /**
     * The address of the route, with a value in the place of each parameter.
     */
    private function addressOf(Route $route): string
    {
        return '/'.preg_replace('/\{[^}]+\}/', '1', $route->uri());
    }

    /**
     * Whether one of the paths matches the address. A path whose only star stands at its end matches all that starts with
     * it; in any other path a star stands for one part between two slashes.
     *
     * @param  list<string>  $paths
     * @param  string  $address
     * @return bool
     */
    private function isNamedIn(array $paths, string $address): bool
    {
        return array_any($paths, static function (string $path) use ($address): bool {
            $isStart = substr_count($path, '*') === 1 && str_ends_with($path, '*');

            return $isStart
                ? str_starts_with($address, substr($path, 0, -1))
                : fnmatch($path, $address, FNM_PATHNAME);
        });
    }
}
