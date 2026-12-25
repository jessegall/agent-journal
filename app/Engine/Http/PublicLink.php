<?php

declare(strict_types=1);

namespace App\Engine\Http;

use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Options\Option;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * An https link a user gave, with the one public address its request is sent to, so the name cannot lead to an inner
 * address between the check and the request.
 */
final readonly class PublicLink
{
    private const int HTTPS_PORT = 443;

    /**
     * A plain host name, so that this check and curl never read two different hosts in one link.
     */
    private const string HOST_NAME = '/^[a-z0-9-]+(\.[a-z0-9-]+)+$/iD';

    /**
     * Ranges PHP takes for public that are not: IPv4 addresses written as IPv6, multicast, reserved ones and the address
     * a cloud answers its own machines at.
     */
    private const array INNER_RANGES = [
        '64:ff9b::/96',
        '64:ff9b:1::/48',
        '::/96',
        '3fff::/20',
        '5f00::/16',
        'fec0::/10',
        'ff00::/8',
        '224.0.0.0/4',
        '192.88.99.0/24',
        '168.63.129.16/32',
    ];

    private function __construct(
        public string $url,
        private string $host,
        private string $address,
        private int $port = self::HTTPS_PORT,
    ) {}

    /**
     * The link with its address; refused when it is not https, holds a login or a port of its own, or leads to any address
     * that is not public.
     *
     * @param  string  $url
     * @param  Contracts\DnsHostResolver  $hosts
     * @return self
     *
     * @throws PublicAddressRefused
     */
    public static function of(string $url, Contracts\DnsHostResolver $hosts): self
    {
        $link = self::ofServer($url, $hosts);

        throw_unless($link->port === self::HTTPS_PORT, PublicAddressRefused::notPublic($url));

        return $link;
    }

    /**
     * The link to a server that may have a port of its own, with its address; refused when it is not https, holds a
     * login, or leads to any address that is not public.
     *
     * @param  string  $url
     * @param  Contracts\DnsHostResolver  $hosts
     * @return self
     *
     * @throws PublicAddressRefused
     */
    public static function ofServer(string $url, Contracts\DnsHostResolver $hosts): self
    {
        $fields = parse_url($url) ?: [];
        $host = self::plainHttpsHostOf($fields)->getOrThrow(PublicAddressRefused::notPublic($url));

        $addresses = $hosts->addressesOf($host);

        if ($addresses === [] || ! array_all($addresses, self::isPublic(...))) {
            throw PublicAddressRefused::notPublic($url);
        }

        return new self($url, $host, $addresses[0], $fields['port'] ?? self::HTTPS_PORT);
    }

    /**
     * The bare host name of an https link without a login; none for any other link.
     *
     * @param  array<string, mixed>  $fields
     * @return Option<string>
     */
    private static function plainHttpsHostOf(array $fields): Option
    {
        $isHttps = isset($fields['scheme']) && $fields['scheme'] === 'https';
        $hasLogin = isset($fields['user']) || isset($fields['pass']);
        $isPlain = $isHttps && ! $hasLogin;

        return Option::fromArraysValue($fields, 'host')
            ->filter(self::isBareName(...))
            ->filter(static fn (): bool => $isPlain);
    }

    /**
     * Whether the host is a bare host name.
     */
    private static function isBareName(mixed $host): bool
    {
        return is_string($host) && preg_match(self::HOST_NAME, $host) === 1;
    }

    /**
     * The link with its host tied to the address that was checked, as curl takes it.
     */
    public function pinned(): string
    {
        $address = str_contains($this->address, ':') ? "[{$this->address}]" : $this->address;

        return "{$this->host}:{$this->port}:{$address}";
    }

    /**
     * Whether the address lies on the public internet.
     */
    private static function isPublic(string $address): bool
    {
        $isGlobal = filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false;

        return $isGlobal && ! IpUtils::checkIp($address, self::INNER_RANGES);
    }
}
