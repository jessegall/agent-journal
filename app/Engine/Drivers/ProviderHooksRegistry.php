<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Options\Option;
use Illuminate\Contracts\Container\Container;

/**
 * Every provider's hooks by the provider's key, which its relay names it with.
 */
final readonly class ProviderHooksRegistry
{
    /**
     * @param  Container  $container
     * @param  array<string, class-string<ProviderHookProtocol>>  $hooks
     */
    public function __construct(private Container $container, private array $hooks) {}

    /**
     * The hooks of the provider stored under the key, none for a key of no provider.
     *
     * @param  string  $provider
     * @return Option<ProviderHookProtocol>
     */
    public function hooksFor(string $provider): Option
    {
        return Option::fromValue($this->hooks[$provider] ?? null)->map($this->container->make(...));
    }

    /**
     * The hooks of the program the driver runs.
     *
     * @param  class-string<Driver>  $driver
     * @return ProviderHookProtocol
     */
    public function ofDriver(string $driver): ProviderHookProtocol
    {
        $provider = $driver::provider();

        return $this->container->make($this->hooks[new $provider()->key()]);
    }
}
