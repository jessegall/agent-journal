<?php

declare(strict_types=1);

namespace App\Http\Examples;

use App\Engine\Options\Option;
use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;

/**
 * Gives the address of the example of a page, which lies under /examples at the path of the page itself.
 */
final readonly class ExampleAddress
{
    /**
     * The name of the part of the address that says which record is open.
     */
    public const string OPENED = 'opened';

    /**
     * What the names of the routes of all examples begin with.
     */
    public const string ROUTES = 'examples.';

    /**
     * The path all examples lie under.
     */
    private const string FOLDER = '/examples';

    public function __construct(private Router $router, private UrlGenerator $urls) {}

    /**
     * The address of the example of the page at the path; none for a page without one.
     *
     * @param  string  $path  of the page, such as /tasks
     * @return Option<string>
     */
    public function findOf(string $path): Option
    {
        $name = self::nameOf($path);

        return Option::when($this->router->has($name), fn (): string => $this->urls->route($name, absolute: false));
    }

    /**
     * The address of the example with one of its records open.
     */
    public function ofRecord(string $path, string $key): string
    {
        return $this->urls->route(self::nameOf($path), [self::OPENED => $key], absolute: false);
    }

    /**
     * The path of the route of the example.
     */
    public static function pathOf(string $path): string
    {
        return self::FOLDER.'/'.trim($path, '/').'/{'.self::OPENED.'?}';
    }

    /**
     * The path of the page an example shows; any other path as it is.
     */
    public static function pagePathOf(string $path): string
    {
        if (str_starts_with($path, self::FOLDER.'/')) {
            return substr($path, strlen(self::FOLDER));
        }

        return $path;
    }

    /**
     * The name of the route of the example.
     */
    public static function nameOf(string $path): string
    {
        return self::ROUTES.str_replace('/', '.', trim($path, '/'));
    }
}
