<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Support\MachineRoute;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Session\Middleware\StartSession;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The check on forged requests writes to the session, so a route without a session that keeps the check always fails.
 */
#[TestSubject(MachineRoute::class)]
final class MachineRouteTest extends EngineTestCase
{
    public function test_a_route_without_a_session_leaves_out_the_check_on_forged_requests_too(): void
    {
        $routes = $this->app->make(Router::class)->getRoutes()->getRoutes();
        $broken = array_filter($routes, self::keepsTheCheckAlone(...));

        $this->assertSame([], array_values(array_map(static fn (Route $route): string => $route->uri(), $broken)));
    }

    /**
     * Whether the route starts no session and still checks for forged requests.
     */
    private static function keepsTheCheckAlone(Route $route): bool
    {
        $excluded = $route->excludedMiddleware();

        return in_array(StartSession::class, $excluded, true)
            && ! in_array(PreventRequestForgery::class, $excluded, true)
            && ! in_array('web', $excluded, true);
    }
}
