<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Options\Option;
use App\Engine\Reflection\ReflectorFactory;
use App\Http\Controllers\RenderPageController;
use App\Http\Pages\PageObject;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;

/**
 * Reads which part of an address belongs to a class that pages extend: the route values all of its pages have. Every page
 * about a record names that record, and only the pages of one of its versions name the version too.
 */
#[Singleton]
final class PageFamilyReader
{
    /**
     * The names of the route values by class, each worked out once, as routes stay the same while the journal runs.
     *
     * @var array<class-string, list<string>>
     */
    private array $routeValues = [];

    public function __construct(private readonly Router $router, private readonly ReflectorFactory $reflectors) {}

    /**
     * The names of the route values that every page of the class has.
     *
     * @param  class-string  $class
     * @return list<string>
     */
    public function routeValuesOf(string $class): array
    {
        return $this->routeValues[$class] ??= $this->sharedRouteValuesOf($class);
    }

    /**
     * The pages that are or extend the class, each with the names of its route values.
     *
     * @param  class-string  $class
     * @return array<class-string<PageObject>, list<string>>
     */
    public function pagesOf(string $class): array
    {
        $pages = [];

        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            foreach (self::pageOf($route) as $page) {
                if ($this->reflectors->make($page)->is($class)) {
                    $pages[$page] = array_values($route->parameterNames());
                }
            }
        }

        return $pages;
    }

    /**
     * The names that stand in the route of every page of the class.
     *
     * @param  class-string  $class
     * @return list<string>
     */
    private function sharedRouteValuesOf(string $class): array
    {
        $names = array_values($this->pagesOf($class));

        if ($names === []) {
            return [];
        }

        $shared = array_intersect(...$names);

        return array_values($shared);
    }

    /**
     * The page the route draws; none for a route that draws no page.
     *
     * @param  Route  $route
     * @return Option<class-string<PageObject>>
     */
    private static function pageOf(Route $route): Option
    {
        return Option::fromValue($route->defaults[RenderPageController::PAGE] ?? null);
    }
}
