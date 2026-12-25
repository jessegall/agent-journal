<?php

declare(strict_types=1);

namespace Tests\PageActions;

use App\Engine\Data\JournalDto;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Str;

/**
 * An action a page offers, as the browser sends it: its address, what it sends, and the props the page asks for itself.
 */
final class PressedAction extends JournalDto
{
    /**
     * @param  string  $method
     * @param  string  $href
     * @param  array<string, mixed>  $values
     * @param  list<string>  $only
     */
    public function __construct(
        public readonly string $method,
        public readonly string $href,
        public readonly array $values = [],
        public readonly array $only = [],
    ) {}

    /**
     * The name of the command or the route the action runs, by which one of a kind is told from the others.
     */
    public function name(Router $router): string
    {
        $route = $router->getRoutes()->match(Request::create($this->href, Str::upper($this->method)));
        $command = $route->parameter('command');

        return is_string($command) ? $command : $route->getName() ?? Str::before($route->uri(), '/{');
    }
}
