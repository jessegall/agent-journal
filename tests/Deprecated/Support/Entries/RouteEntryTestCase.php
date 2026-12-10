<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Entries;

use App\Support\Reflection\Reflector;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\HttpFoundation\Response;
use Tests\Fixtures\Agents\TestStart;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\TestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\DeclaredCommandReader;
use Tests\Deprecated\Support\Entries\PageConstantScan;

/**
 * The entry test of one route method, named by the class's #[TestsRoute]: the arranged call reaches the route as its
 * caller, answers with a success or a redirect, and sends on exactly the commands expected, each one the action
 * declares with #[Dispatches] and each through every middleware; a page also renders its declared component.
 */
abstract class RouteEntryTestCase extends TestCase
{
    use CommitsHookRecords;

    /**
     * None by name: the commands of the test commit, as a repeatable read one must, and what the test wrote is emptied
     * when it ends.
     */
    protected const array TABLES = [];

    abstract protected function arrange(TestJournal $journal): RouteCall;

    public function test_the_request_is_reached_and_dispatches_what_it_declares(): void
    {
        $this->assertReachedAndDispatchesItsCommands($this->arrangedCall());
    }

    /**
     * Sends the call as its caller: the answer is no error, the commands it sends are the declared ones and exactly
     * those it expects, and a page renders its declared component; a test of a second case of the route sends its own.
     */
    protected function assertReachedAndDispatchesItsCommands(RouteCall $call): void
    {
        if ($call->caller === Caller::User && $this->entry()->method === 'GET') {
            $this->journal->installProfiles();
        }

        $this->journal->recordCommands()->recorderReplies($call->replies);

        $response = $this->send($call, $call->caller);

        $this->assertLessThan(400, $response->getStatusCode(), (string) $response->getContent());

        if ($call->reply !== []) {
            $response->assertJson($call->reply);
        }

        $this->journal->assertDispatchedOnlyDeclared(
            DeclaredCommandReader::ofRoute($this->route()),
            (string) $this->route()->getControllerClass(),
        )
            ->assertDispatchedExactly($call->expected);
        $this->assertRendersItsPage($response);
    }

    /**
     * The arranged call, checked against the caller the route's middleware lets in.
     */
    protected function arrangedCall(): RouteCall
    {
        $call = $this->arrange($this->journal);
        $middleware = array_values($this->route()->gatherMiddleware());
        $replies = Caller::of($middleware);

        $this->assertSame(
            $replies,
            $call->caller,
            "{$this->entry()->entryName()} answers a {$replies->value} caller: arrange the call as one.",
        );

        if ($call->caller === Caller::Agent) {
            $this->journal->heartbeatOf($this->startOf($call));
        }

        return $call;
    }

    /**
     * Sends the call's method, address and payload as the caller, with the request verb of the test journal that
     * signs as that caller.
     *
     * @return TestResponse<Response>|TestResponse<HttpResponse>
     */
    protected function send(RouteCall $call, Caller $caller): TestResponse
    {
        $method = $this->entry()->method;
        [$parameters, $query] = $this->addressOf($call);
        $name = $this->entry()->name;
        $target = $this->targetOf($call);

        return match ($caller) {
            Caller::Agent => $this->journal->agentCall(
                $this->startOf($call),
                $method,
                $target,
                $call->payload,
                headers: $call->headers,
            ),
            Caller::Public => $this->sendPublic($call, $parameters, $query),
            Caller::Guest, Caller::User => $this->journal->jsonRoute(
                $method,
                $name,
                $parameters,
                $query,
                $call->payload,
                $call->headers,
            ),
        };
    }

    /**
     * A public call, sent as it is.
     *
     * @param  array<string, mixed>  $parameters
     * @param  array<string, mixed>  $query
     * @return TestResponse<HttpResponse>
     */
    private function sendPublic(RouteCall $call, array $parameters, array $query): TestResponse
    {
        return $this->journal->jsonRoute(
            $this->entry()->method,
            $this->entry()->name,
            $parameters,
            $query,
            $call->payload,
            $call->headers,
        );
    }

    /**
     * The address the call goes to: the route with its parameters and query.
     */
    protected function targetOf(RouteCall $call): string
    {
        [$parameters, $query] = $this->addressOf($call);

        return route($this->entry()->name, [...$parameters, ...$query], false);
    }

    protected function route(): Route
    {
        $route = $this->app->make(Router::class)->getRoutes()->getByName($this->entry()->name);
        $this->assertNotNull($route, "No route is named {$this->entry()->name}.");

        return $route;
    }

    protected function entry(): TestsRoute
    {
        return Reflector::of($this)->attribute(TestsRoute::class);
    }

    /**
     * The route's parameters and query: those the call names, or those a recorded page request's address holds, which
     * must be an address of this route.
     *
     * @return array{array<string, mixed>, array<string, mixed>}
     */
    private function addressOf(RouteCall $call): array
    {
        if ($call->recordedAddress === null) {
            return [$call->parameters, $call->query];
        }

        $request = Request::create($call->recordedAddress, $this->entry()->method);
        $matched = $this->app->make(Router::class)->getRoutes()->match($request);
        $this->assertSame($this->entry()->name, $matched->getName(), "{$call->recordedAddress} is not this route.");

        // The address's own parameters only: a route's defaults, such as its declaration, are not part of it.
        $parameters = array_intersect_key($matched->parameters(), array_flip($matched->parameterNames()));

        return [$parameters, $request->query->all()];
    }

    private function startOf(RouteCall $call): TestStart|string
    {
        $this->assertNotNull($call->signer, 'An agent call is signed by a start: name it in RouteCall::as.');

        return $call->signer;
    }

    /**
     * A page visit renders one of the pages its controller names in a constant, PAGE or one ending in _PAGE.
     *
     * @param  TestResponse<Response>|TestResponse<HttpResponse>  $response
     */
    private function assertRendersItsPage(TestResponse $response): void
    {
        $controller = $this->route()->getControllerClass();

        if ($this->entry()->method !== 'GET' || $controller === null || ! Reflector::isExistingClass($controller)) {
            return;
        }

        $pages = PageConstantScan::pagesOf($controller);

        if ($pages === []) {
            return;
        }

        $response->assertInertia(
            fn (AssertableInertia $page) => $this->assertContains($page->toArray()['component'], $pages),
        );
    }
}
