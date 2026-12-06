<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Hooks;

use App\Drivers\Contracts\DriverAdapter;
use App\Drivers\Contracts\DriverAdapterRegistry;
use App\Drivers\Exceptions\HookProtocolUnknown;
use App\Http\Requests\Hooks\HookRequest;
use App\Support\Resolver\AbstractResolver;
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
