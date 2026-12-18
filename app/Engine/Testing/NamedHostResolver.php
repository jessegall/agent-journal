<?php

declare(strict_types=1);

namespace App\Engine\Testing;

use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Options\Option;
use Override;

/**
 * A stand-in for DNS: the hosts a test names, each with its addresses.
 */
final readonly class NamedHostResolver implements DnsHostResolver
{
    /**
     * @param  array<string, list<string>>  $addresses
     */
    public function __construct(private array $addresses) {}

    #[Override]
    public function addressesOf(string $host): array
    {
        return Option::fromArraysValue($this->addresses, $host)->getOrElse([]);
    }
}
