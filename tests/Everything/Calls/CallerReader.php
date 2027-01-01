<?php

declare(strict_types=1);

namespace Tests\Everything\Calls;

use App\Http\Middleware\ActAsDriverRun;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;

/**
 * Reads from the middleware of a route who calls it: a user, a visitor, a run of an agent or a linked folder.
 */
final readonly class CallerReader
{
    /**
     * The caller the route lets through.
     */
    public static function of(Route $route): Caller
    {
        $middleware = array_map(
            static fn (mixed $name): string => is_string($name) ? Str::before($name, ':') : '',
            array_diff($route->gatherMiddleware(), $route->excludedMiddleware()),
        );

        return match (true) {
            in_array($route->getName(), ['artifacts.play.page', 'artifacts.play.screen'], true) => Caller::PlayFrame,
            str_starts_with((string) $route->getName(), 'folder-work.') => Caller::FolderAgents,
            in_array(ActAsDriverRun::class, $middleware, true) => Caller::Run,
            in_array('guest', $middleware, true) => Caller::Visitor,
            in_array('auth', $middleware, true) => Caller::User,
            default => Caller::Folder,
        };
    }

    /**
     * Whether the route takes only an address the journal signed.
     */
    public static function isSigned(Route $route): bool
    {
        return array_any($route->gatherMiddleware(), static fn (mixed $name): bool => is_string($name)
            && Str::before($name, ':') === 'signed');
    }
}
