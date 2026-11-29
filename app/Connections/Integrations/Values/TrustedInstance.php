<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Values;

use Symfony\Component\HttpFoundation\IpUtils;

/**
 * A self-hosted installation on a private network that the operator lets integration credentials reach: its exact
 * host, port and path prefix, and the network range its addresses must lie in.
 */
final readonly class TrustedInstance
{
    public function __construct(public string $host, public int $port, public string $prefix, public string $network) {}

    /**
     * @param  array{host: string, port: int, prefix: string, network: string}  $entry
     */
    public static function fromSetting(array $entry): self
    {
        return new self(strtolower($entry['host']), $entry['port'], rtrim($entry['prefix'], '/'), $entry['network']);
    }

    public function admits(Recipient $recipient, string $address): bool
    {
        $path = (string) parse_url($recipient->urlTemplate, PHP_URL_PATH);

        return $recipient->host === $this->host
            && $recipient->port === $this->port
            && ($this->prefix === '' || $path === $this->prefix || str_starts_with($path, "{$this->prefix}/"))
            && IpUtils::checkIp($address, $this->network);
    }
}
