<?php

declare(strict_types=1);

namespace App\Projects;

use App\Projects\Contracts\HostAddresses;
use App\Projects\Exceptions\UnsafeRepository;

/**
 * Which repository addresses the journal clones from: an https address with no sign-in, query or fragment, whose host
 * resolves only to public addresses, so no clone reaches this machine, its network or a credential.
 */
final readonly class PublicRepositories
{
    /**
     * The longest repository address the journal takes.
     */
    public const int ADDRESS_MAXIMUM = 2048;

    public function __construct(private HostAddresses $addresses) {}

    /**
     * The address as the journal clones it: scheme, host, port and path, nothing else.
     *
     * @throws UnsafeRepository
     */
    public function publicUrl(string $address): string
    {
        $address = trim($address);
        $parts = parse_url($address);

        $isHttps = is_array($parts) && strtolower($parts['scheme'] ?? '') === 'https' && isset($parts['host']);

        if (strlen($address) > self::ADDRESS_MAXIMUM || ! $isHttps) {
            throw UnsafeRepository::notHttps();
        }

        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw UnsafeRepository::carriesCredentials();
        }

        $host = strtolower($parts['host']);
        $addresses = $this->addresses->of($host);

        if ($addresses === [] || array_any($addresses, fn (string $ip) => ! self::isPublic($ip))) {
            throw UnsafeRepository::notPublic();
        }

        $port = isset($parts['port']) ? ":{$parts['port']}" : '';

        return "https://{$host}{$port}".($parts['path'] ?? '');
    }

    /**
     * Whether the address is a public one: not private, loopback, link-local or reserved, in IPv4 or IPv6.
     */
    private static function isPublic(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }
}
