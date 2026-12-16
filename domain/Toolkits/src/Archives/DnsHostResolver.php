<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use Domain\Toolkits\Archives\Contracts\HostResolver;
use Override;

/**
 * Looks addresses up in DNS; a name that cannot be looked up has none.
 */
final readonly class DnsHostResolver implements HostResolver
{
    #[Override]
    public function addressesOf(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];
        $addresses = array_map(static fn (array $record): string => $record['ip'] ?? $record['ipv6'] ?? '', $records);

        return array_values(array_filter($addresses));
    }
}
