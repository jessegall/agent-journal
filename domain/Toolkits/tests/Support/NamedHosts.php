<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use Domain\Toolkits\Archives\Contracts\HostResolver;
use Override;

/**
 * A stand-in for DNS: the hosts a test names, each with its addresses.
 */
final readonly class NamedHosts implements HostResolver
{
    /**
     * @param  array<string, list<string>>  $addresses
     */
    public function __construct(private array $addresses) {}

    #[Override]
    public function addressesOf(string $host): array
    {
        return $this->addresses[$host] ?? [];
    }
}
