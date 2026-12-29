<?php

declare(strict_types=1);

namespace Tests\Everything\Inputs;

use App\Engine\Options\Option;
use App\Http\Support\EndpointRequestReader;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

/**
 * Makes the inputs of an endpoint from the rules of its form request.
 */
final readonly class RouteInputs
{
    public function __construct(
        private Container $container,
        private EndpointRequestReader $requests,
        private RuleInputs $inputs,
    ) {}

    /**
     * The inputs of the endpoint the request opens; a single empty one when its form asks for nothing.
     *
     * @param  Route  $route
     * @param  Request  $request
     * @param  array<string, mixed>  $heard  the rules by which it refused so far
     * @param  array<string, mixed>  $noted  the values noted for it when its records were made
     * @return list<CallInput>
     */
    public function of(Route $route, Request $request, array $heard = [], array $noted = []): array
    {
        return $this->inputs->of([...$heard, ...$this->rulesOf($route, $request)->getOrElse([])], $noted);
    }

    /**
     * The rules of the form, as it gives them for this request.
     *
     * @param  Route  $route
     * @param  Request  $request
     * @return Option<array<string, mixed>>
     */
    private function rulesOf(Route $route, Request $request): Option
    {
        return $this->requests->requestOf($route)
            ->filter(static fn (string $class): bool => method_exists($class, 'rules'))
            ->map(function (string $class) use ($route, $request): array {
                $form = $class::createFrom($request)->setContainer($this->container);
                $form->setRouteResolver(static fn (): Route => $route);

                return $this->container->call([$form, 'rules']);
            });
    }
}
