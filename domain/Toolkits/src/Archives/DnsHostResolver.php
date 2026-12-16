<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

/**
 * Looks up the addresses a host name leads to; a name that cannot be looked up has none. A test resolver subclasses
 * this to answer from a fixed set.
 */
readonly class DnsHostResolver
{
    /**
     * Every IPv4 and IPv6 address of the host; none for a name that leads nowhere.
     *
     * @param  string  $host
     * @return list<string>
     */
    public function addressesOf(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];
        $addresses = array_map(static fn (array $record): string => $record['ip'] ?? $record['ipv6'] ?? '', $records);

        return array_values(array_filter($addresses));
    }
}
