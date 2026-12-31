<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Options\Option;
use App\Http\Passwords\PasswordRule;
use App\Http\Support\EndpointRequestReader;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request through once the user typed their password. It runs behind all other middleware of the route, and checks
 * the rules of the endpoint first, so nobody confirms what would be refused.
 */
final readonly class RequirePassword
{
    public function __construct(
        private PasswordRule $rule,
        private EndpointRequestReader $requests,
        private Container $app,
    ) {}

    /**
     * The middleware as a route takes it, with the key of the text that names the action in the dialog.
     */
    public static function named(string $actionKey): string
    {
        return self::class.":{$actionKey}";
    }

    /**
     * Whether the middleware of a route is this one.
     */
    public static function is(string $middleware): bool
    {
        return Str::before($middleware, ':') === self::class;
    }

    /**
     * Passes a confirmed request on, and stops any other with the question for the password.
     */
    public function handle(Request $request, Closure $next, string ...$actionKeys): Response
    {
        $form = $this->requests->requestOf($request->route())->map($this->app->make(...));

        $this->rule->assertConfirmed($request, $form, Option::fromValue(array_first($actionKeys)));

        return $next($request);
    }
}
