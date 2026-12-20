<?php

declare(strict_types=1);

namespace App\Engine\SystemLog;

use App\Engine\Options\Option;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;

/**
 * Reads where the running code was started from: the route of a request or the name of a console command.
 */
final readonly class LogSourceReader
{
    public function __construct(private Application $app, private Router $router) {}

    /**
     * The route with its method, such as GET settings/request-log/{entry}, without the values in its address, or the command.
     *
     * @return Option<string>
     */
    public function current(): Option
    {
        if ($this->app->runningInConsole()) {
            return Option::fromValue($_SERVER['argv'][1] ?? null);
        }

        return Option::fromValue($this->router->getCurrentRoute())
            ->map(fn (Route $route): string => "{$this->router->getCurrentRequest()->method()} {$route->uri()}");
    }
}
