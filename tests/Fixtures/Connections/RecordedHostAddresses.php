<?php

declare(strict_types=1);

namespace Tests\Fixtures\Connections;

use App\Projects\Contracts\HostAddresses;

/**
 * A provider's addresses as a recording of its resolver gave them: the recorded host answers its recorded addresses,
 * every other host none.
 */
final readonly class RecordedHostAddresses implements HostAddresses
{
    /**
     * @param  list<string>  $addresses
     */
    public function __construct(private string $host, private array $addresses) {}

    public function of(string $hostName): array
    {
        return $hostName === $this->host ? $this->addresses : [];
    }
}
