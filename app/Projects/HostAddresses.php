<?php

declare(strict_types=1);

namespace App\Projects;

use App\Projects\Contracts\HostAddresses as HostAddressesContract;

/**
 * A host name's addresses as the system's resolver gives them; an address literal is its own.
 */
final readonly class HostAddresses implements HostAddressesContract
{
    public function of(string $hostName): array
    {
        $literal = trim($hostName, '[]');

        if (filter_var($literal, FILTER_VALIDATE_IP) !== false) {
            return [$literal];
        }

        $records = dns_get_record($hostName, DNS_A | DNS_AAAA);

        if (! is_array($records)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn (array $record) => (string) ($record['ip'] ?? $record['ipv6'] ?? ''),
            $records,
        )));
    }
}
