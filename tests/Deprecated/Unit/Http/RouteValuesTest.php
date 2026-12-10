<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Http;

use App\Deprecated\Http\Requests\Agents\AgentsRequest;
use App\Deprecated\Http\Requests\Web\Exceptions\RouteValueMissing;
use App\Deprecated\Http\Requests\Web\RouteValueReader;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Tests\Deprecated\TestCase;

/**
 * A request reads a value of its route, and a request used on a route without that value throws instead of reading
 * an empty one; a page's target request throws as soon as it is resolved on such a route.
 */
final class RouteValuesTest extends TestCase
{
    public function test_a_value_the_route_has_is_read(): void
    {
        $request = $this->requestOn('tasks/{task}', 'tasks.task', ['task' => '12']);

        $this->assertSame('12', RouteValueReader::textOf($request, 'task'));
    }

    public function test_a_route_without_the_value_throws_naming_the_value_and_the_route(): void
    {
        $request = $this->requestOn('tasks', 'tasks.list', []);

        try {
            RouteValueReader::textOf($request, 'task');
            $this->fail('A missing route value was read.');
        } catch (RouteValueMissing $missing) {
            $this->assertSame(['task', 'tasks.list'], [$missing->parameter, $missing->routeName]);
        }
    }

    public function test_a_target_request_resolved_on_a_route_without_its_target_throws(): void
    {
        $request = $this->requestOn('agents', 'agents.list', []);
        $this->app->instance('request', $request);

        $this->expectException(RouteValueMissing::class);

        $this->app->make(AgentsRequest::class);
    }

    /**
     * @param  array<string, string>  $values
     */
    private function requestOn(string $uri, string $name, array $values): Request
    {
        $route = new Route('GET', $uri, [])->name($name);
        $request = Request::create('/'.$uri);
        $route->bind($request);

        foreach ($values as $parameter => $value) {
            $route->setParameter($parameter, $value);
        }

        $request->setRouteResolver(fn (): Route => $route);

        return $request;
    }
}
