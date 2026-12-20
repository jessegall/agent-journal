<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Controllers\RenderPageController;
use App\Http\Screens\Dto\PageAddress;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Reads which page an address of the journal opens.
 */
final readonly class PageAddressReader
{
    public function __construct(private Router $router) {}

    /**
     * The page the address opens, with its route values and its query; none for an address that opens no page.
     *
     * @param  string  $address  from the root of the site, such as /settings/request-log?page=2
     * @return Option<PageAddress>
     */
    public function pageAt(string $address): Option
    {
        if (! str_starts_with($address, '/')) {
            return None::create();
        }

        $request = Request::create($address);

        try {
            $route = $this->router->getRoutes()->match($request);
        } catch (HttpExceptionInterface) {
            return None::create();
        }

        if (! isset($route->defaults[RenderPageController::PAGE])) {
            return None::create();
        }

        $request->setRouteResolver(static fn () => $route);

        return new Some(PageAddress::ofRequest($request));
    }
}
