<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Entries;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Mcp\Support\McpCall;
use App\Deprecated\Mcp\Tools\JournalTool;
use App\Engine\Reflection\AttributeCollection;
use App\Engine\Reflection\Reflector;
use Illuminate\Container\Container;
use Illuminate\Contracts\Http\Kernel as HttpKernelContract;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Str;

/**
 * The commands an entry point declares it sends with #[DispatchesCommand]: on a route's action method, or on a tool's class.
 */
final readonly class DeclaredCommandReader
{
    /**
     * @return list<class-string<Command<mixed>>>
     */
    public static function ofRoute(Route $route): array
    {
        $controller = (string) $route->getControllerClass();

        // A route answered by a closure, such as the MCP endpoint, declares no command of its own.
        if ($controller === '') {
            return self::ofMiddleware($route);
        }

        // Laravel names an invokable controller's action by the controller itself.
        $action = $route->getActionMethod() === $controller ? '__invoke' : $route->getActionMethod();

        $declared = self::commandsOf(Reflector::of($controller)->method($action)->attributes(DispatchesCommand::class));

        return [...$declared, ...self::ofMiddleware($route)];
    }

    /**
     * The commands the route's middleware declares it sends itself, such as a host call's recorded answer.
     *
     * @return list<class-string<Command<mixed>>>
     */
    private static function ofMiddleware(Route $route): array
    {
        $commands = [];

        foreach (Container::getInstance()->make(Router::class)->gatherRouteMiddleware($route) as $middleware) {
            $class = Str::before((string) $middleware, ':');

            if (Reflector::exists($class)) {
                $commands = [...$commands, ...self::commandsOf(Reflector::of($class)->attributes(DispatchesCommand::class))];
            }
        }

        return $commands;
    }

    /**
     * The commands the middleware of every request declares it sends itself, such as the request log's entry: the
     * request's own bookkeeping, outside any route's action.
     *
     * @return list<class-string<Command<mixed>>>
     */
    public static function ofGlobalMiddleware(): array
    {
        $commands = [];

        $kernel = Container::getInstance()->make(HttpKernelContract::class);
        $global = $kernel instanceof HttpKernel ? $kernel->getGlobalMiddleware() : [];

        foreach ($global as $middleware) {
            $class = Str::before((string) $middleware, ':');

            if (Reflector::exists($class)) {
                $commands = [...$commands, ...self::commandsOf(Reflector::of($class)->attributes(DispatchesCommand::class))];
            }
        }

        return $commands;
    }

    /**
     * @param  class-string<JournalTool>  $tool
     * @return list<class-string<Command<mixed>>>
     */
    public static function ofTool(string $tool): array
    {
        $toolCommands = self::commandsOf(Reflector::of($tool)->attributes(DispatchesCommand::class));
        $callCommands = self::commandsOf(Reflector::of(McpCall::class)->attributes(DispatchesCommand::class));

        return [...$toolCommands, ...$callCommands];
    }

    /**
     * @param  AttributeCollection<DispatchesCommand>  $attributes
     * @return list<class-string<Command<mixed>>>
     */
    private static function commandsOf(AttributeCollection $attributes): array
    {
        return array_map(fn (DispatchesCommand $dispatches) => $dispatches->command, iterator_to_array($attributes, false));
    }
}
