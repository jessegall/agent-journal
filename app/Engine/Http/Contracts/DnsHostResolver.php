<?php

declare(strict_types=1);

namespace App\Engine\Http\Contracts;

use App\Engine\Http;
use Illuminate\Container\Attributes\Bind;

/**
 * Looks up the addresses a host name leads to.
 */
#[Bind(Http\DnsHostResolver::class)]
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
