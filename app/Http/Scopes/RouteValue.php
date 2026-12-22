<?php

declare(strict_types=1);

namespace App\Http\Scopes;

use App\Http\Pages\Contracts\ScopeValue;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Override;

/**
 * The value of one of the route's parameters, such as the actor id in /notes/actors/{actor}.
 */
final readonly class RouteValue implements ScopeValue
{
    public function __construct(private string $parameter) {}

    /**
     * The parameter's value in the request's route.
     */
    #[Override]
    public function of(Request $request, Container $container): string
    {
        return $this->in($request);
    }

    /**
     * The route value as the address of the request has it.
     */
    public function in(Request $request): string
    {
        return (string) $request->route($this->parameter);
    }
}
