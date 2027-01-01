<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Controllers;

use App\Engine\Attributes\RawData;
use App\Engine\Options\Option;
use Domain\Demos\Http\Requests\DemoDoorCheckRequest;
use Domain\Demos\Support\DemoDoor;
use Illuminate\Http\JsonResponse;

/**
 * Answers the proxy of the demos with what stands at an address now.
 */
#[RawData('The answer the proxy reads, in the shape of rust/demos/src/journal.rs.')]
final readonly class CheckDemoDoorController
{
    public function __construct(private DemoDoor $door) {}

    public function __invoke(DemoDoorCheckRequest $request): JsonResponse
    {
        $grant = Option::fromValue($request->input('grant'));
        $route = $this->door->routeAt($request->string('host')->value(), $grant);

        return new JsonResponse([
            'launch' => Option::plainValueOf($route->launch),
            'cookies' => $route->cookies,
            'socket' => Option::plainValueOf($route->socket),
            'demo' => Option::plainValueOf($route->demoId),
            'run' => Option::plainValueOf($route->runNumber),
        ]);
    }
}
