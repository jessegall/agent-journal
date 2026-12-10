<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation;

use App\Deprecated\Http\Navigation\Contracts\DeclaredPageCatalogue as DeclaredPagesContract;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Routing\Router;

/**
 * The journal's pages among the named routes: a page's route carries the page mark, so an action's route is never
 * taken for a page.
 *
 * @deprecated
 */
final readonly class DeclaredPageCatalogue implements DeclaredPagesContract
{
    /**
     * The route default that marks a route as a page's.
     */
    public const string PAGE_MARK = 'journal.page';

    public function __construct(private Router $router, private UrlGenerator $urls) {}

    public function declares(string $page): bool
    {
        $route = $this->router->getRoutes()->getByName($page);

        return $route !== null && array_key_exists(self::PAGE_MARK, $route->defaults);
    }

    public function addressOf(string $page, array $arguments): string
    {
        return $this->urls->route($page, $arguments, false);
    }
}
