<?php

declare(strict_types=1);

namespace Tests\Everything\Calls;

use Illuminate\Routing\Route;
use Illuminate\Routing\Router;

/**
 * Every endpoint of the journal, as the routes of the app and of its domains name them.
 */
final class EndpointList
{
    /**
     * The endpoints through which every command and every tool is called: EveryActionTest and EveryToolTest go over
     * those.
     */
    private const array CALLS_ANOTHER = [
        'POST actions/{command}/{target?}',
        'POST agent/mcp/v1',
        'POST mcp',
    ];

    /**
     * The names of the endpoints, read once for a process.
     *
     * @var list<string>
     */
    private static array $names = [];

    /**
     * The endpoints that only read, each once, in the order of their addresses.
     *
     * @return iterable<string, array{string}>
     */
    public static function reading(): iterable
    {
        foreach (self::names() as $name) {
            if (str_starts_with($name, 'GET ')) {
                yield $name => [$name];
            }
        }
    }

    /**
     * The endpoints that change something, but for the two that stand for every command and every tool, which have a
     * test of their own.
     *
     * @return iterable<string, array{string}>
     */
    public static function changing(): iterable
    {
        foreach (self::names() as $name) {
            if (! str_starts_with($name, 'GET ') && ! in_array($name, self::CALLS_ANOTHER, true)) {
                yield $name => [$name];
            }
        }
    }

    /**
     * The names of all of them.
     *
     * @return list<string>
     */
    private static function names(): array
    {
        if (self::$names !== []) {
            return self::$names;
        }

        $app = ListedJournal::app();

        $names = array_merge(...array_map(self::namesOf(...), $app->make(Router::class)->getRoutes()->getRoutes()));

        sort($names);

        return self::$names = array_values(array_unique($names));
    }

    /**
     * The route with each of its methods; HEAD is a GET without its body.
     *
     * @param  Route  $route
     * @return list<string>
     */
    private static function namesOf(Route $route): array
    {
        $methods = array_diff($route->methods(), ['HEAD', 'OPTIONS']);

        return array_values(array_map(static fn (string $method): string => "{$method} {$route->uri()}", $methods));
    }
}
