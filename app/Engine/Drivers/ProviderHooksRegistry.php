<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use Illuminate\Contracts\Container\Container;
use PhpOption\Option;

/**
 * Every provider's hooks by the word its relay names the provider with, as the drivers' service provider lists them.
 */
final readonly class ProviderHooksRegistry
{
    /**
     * @param  array<string, class-string<ProviderHookProtocol>>  $hooks
     */
    public function __construct(private Container $container, private array $hooks) {}

    /**
     * The hooks listed under the provider's word, none for a word no provider is listed under.
     *
     * @return Option<ProviderHookProtocol>
     */
    public function hooksFor(string $provider): Option
    {
        return Option::fromValue($this->hooks[$provider] ?? null)->map($this->container->make(...));
    }
}
