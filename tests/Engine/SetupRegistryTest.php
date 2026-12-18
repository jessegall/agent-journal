<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Options\Option;
use App\Engine\Setups\Dto\SetupPosition;
use App\Engine\Setups\SetupRegistry;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;

#[EngineTest(SetupRegistry::class)]
final class SetupRegistryTest extends EngineTestCase
{
    /**
     * The routes.
     */
    private const array ROUTES = [
        'setup.connect',
        'setup.connect.folder',
        'setup.connected',
        'setup.accounts',
        'setup.ready',
    ];

    public function test_every_page_of_a_stage_has_the_number_of_that_stage(): void
    {
        $setups = $this->registryOf(self::ROUTES);

        $stages = array_map(fn (string $route): int|null => $this->positionOf($setups, $route)->map(static fn (SetupPosition $position): int => $position->stage)->getOrElse(null), self::ROUTES);

        $this->assertSame([1, 2, 3, 4, null], $stages);
    }

    public function test_the_ways_back_and_on_follow_the_list(): void
    {
        $setups = $this->registryOf(self::ROUTES);
        $first = $this->positionOf($setups, 'setup.connect')->get();
        $last = $this->positionOf($setups, 'setup.accounts')->get();

        $this->assertTrue($first->backHref()->isEmpty());
        $this->assertSame(route('setup.connected'), $last->backHref()->get());
        $this->assertSame(route('setup.ready'), $last->nextHref());
    }

    public function test_a_stage_nobody_serves_is_left_out_of_the_count(): void
    {
        $setups = $this->registryOf(array_values(array_diff(self::ROUTES, ['setup.accounts'])));
        $connected = $this->positionOf($setups, 'setup.connected')->get();

        $this->assertSame(3, $connected->setup->stageCount());
        $this->assertSame(route('setup.ready'), $connected->nextHref());
    }

    public function test_a_setup_without_its_last_page_is_not_offered(): void
    {
        $this->assertSame([], $this->registryOf(['setup.connect', 'setup.accounts'])->all());
    }

    /**
     * The registry of a journal that serves only these routes.
     *
     * @param  list<string>  $routes
     * @return SetupRegistry
     */
    private function registryOf(array $routes): SetupRegistry
    {
        $router = new Router($this->app->make('events'), $this->app);

        foreach ($routes as $route) {
            $router->get($route, static fn (): null => null)->name($route);
        }

        $router->getRoutes()->refreshNameLookups();

        return new SetupRegistry($router);
    }

    /**
     * Where the page of the route stands.
     *
     * @param  SetupRegistry  $setups
     * @param  string  $name
     * @return Option<SetupPosition>
     */
    private function positionOf(SetupRegistry $setups, string $name): Option
    {
        $request = Request::create('/');
        $route = new Route('GET', '/', static fn (): null => null)->name($name);

        $request->setRouteResolver(static fn (): Route => $route);

        return $setups->positionOf($request);
    }
}
