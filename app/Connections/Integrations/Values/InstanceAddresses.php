<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Values;

/**
 * The addresses of one service installation, resolved once from its base before Connect and kept with the connection:
 * every endpoint, the issuer and Git are built from these roots and never from an address a request or answer names.
 */
final readonly class InstanceAddresses
{
    /**
     * @param  array<string, string>  $roots  each named address (web, api) as an https root
     */
    public function __construct(public InstanceBase $base, public bool $isHosted, private array $roots) {}

    public function root(string $address): string
    {
        return $this->roots[$address];
    }

    /**
     * @param  array<string, string|int>  $values
     */
    public function url(EndpointTemplate $endpoint, array $values = []): string
    {
        return $endpoint->on($this, $values);
    }
}
