<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Tests\Architecture\Support\DeclaredName;
use Tests\Architecture\TestCase;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\Machinery\Architecture\NamesFollowTheRulesTest;

#[TimeLimit(seconds: 10, reason: 'It loads the name grammar and its word lists before it judges the first route.')]
final class RouteNamesTest extends TestCase
{
    public function test_registered_routes_follow_the_project_naming_rules(): void
    {
        $routes = $this->app->make(Router::class)->getRoutes()->getRoutes();
        $faults = $this->faultsOf(array_values($routes));

        $this->assertSame([], $faults, implode("\n", $faults));
    }

    public function test_the_route_name_validation_finds_forbidden_words(): void
    {
        $name = 'documents.ask-feedback';
        $route = new Route(['POST'], 'documents/feedback', fn () => null)->name($name);
        $faults = $this->faultsOf([$route]);

        $this->assertCount(1, $faults);
        $this->assertStringContainsString($name, $faults[0]);
    }

    /**
     * @param  list<Route>  $routes
     * @return list<string>
     */
    private function faultsOf(array $routes): array
    {
        $names = [];

        foreach ($routes as $route) {
            $name = $route->getName();

            if ($name === null) {
                continue;
            }

            $words = str_replace(['.', '-'], '_', $name);
            $names[] = new DeclaredName('route', $words, $name.' → '.$route->uri());
        }

        return NamesFollowTheRulesTest::faultsOf($names);
    }
}
