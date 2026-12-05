<?php

declare(strict_types=1);

namespace App\Http\Navigation;

use App\Http\Navigation\Contracts\AddressRoutes as AddressRoutesContract;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * The route a journal address opens, matched by the router against its routes.
 */
final readonly class AddressRoutes implements AddressRoutesContract
{
    public function __construct(private Router $router) {}

    /**
     * @return Option<Route>
     */
    public function routeAt(string $address): Option
    {
        try {
            return new Some($this->router->getRoutes()->match(Request::create($address)));
        } catch (HttpException) {
            return None::create();
        }
    }
}
