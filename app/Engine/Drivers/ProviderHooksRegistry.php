<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use Illuminate\Contracts\Container\Container;
use PhpOption\Option;

/**
 * Every provider's hooks by the provider's key, which its relay names it with.
 */
final readonly class ProviderHooksRegistry
{
    /**
     * @param  array<string, class-string<ProviderHookProtocol>>  $hooks
     */
    public function __construct(private Container $container, private array $hooks) {}

    /**
     * The hooks of the provider stored under the key, none for a key of no provider.
     *
     * @return Option<ProviderHookProtocol>
     */
    public function hooksFor(string $provider): Option
    {
        return Option::fromValue($this->hooks[$provider] ?? null)->map($this->container->make(...));
    }
}
