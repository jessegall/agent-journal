<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives\Contracts;

use Domain\Toolkits\Archives\DnsHostResolver;
use Illuminate\Container\Attributes\Bind;

/**
 * Looks up the addresses a host name leads to.
 */
#[Bind(DnsHostResolver::class)]
interface HostResolver
{
    /**
     * Every IPv4 and IPv6 address of the host; none for a name that leads nowhere.
     *
     * @return list<string>
     */
    public function addressesOf(string $host): array;
}
