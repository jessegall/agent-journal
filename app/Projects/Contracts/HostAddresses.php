<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

/**
 * The network addresses a host name resolves to, IPv4 and IPv6, so a repository host is judged by where it leads.
 */
interface HostAddresses
{
    /**
     * @return list<string>
     */
    public function of(string $hostName): array;
}
