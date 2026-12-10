<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Hooks;

use App\Deprecated\Drivers\Contracts\DriverAdapter;
use App\Deprecated\Drivers\Contracts\DriverAdapterRegistry;
use App\Deprecated\Drivers\Exceptions\HookProtocolUnknown;
use App\Deprecated\Http\Requests\Hooks\HookRequest;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The adapter of the driver a hook address names; an address naming a protocol no adapter reads is no endpoint.
 *
 * @extends AbstractResolver<DriverAdapter>
 */
#[Scoped]
final class HookAdapterResolver extends AbstractResolver
{
    public function __construct(
        private readonly HookRequest $request,
        private readonly DriverAdapterRegistry $adapters,
    ) {}

    protected function resolveValue(): DriverAdapter
    {
        $driver = $this->request->driver();

        if (! $this->adapters->supports($driver)) {
            throw new NotFoundHttpException(HookProtocolUnknown::for($driver)->getMessage());
        }

        return $this->adapters->for($driver);
    }
}
