<?php

declare(strict_types=1);

namespace App\Engine\Http\Contracts;

/**
 * Looks up the addresses a host name leads to.
 */
interface DnsHostResolver
{
    /**
     * Every IPv4 and IPv6 address of the host; none for a name that leads nowhere.
     *
     * @param  string  $host
     * @return list<string>
     */
    public function addressesOf(string $host): array;
}
