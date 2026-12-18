<?php

declare(strict_types=1);

namespace App\Engine\Http;

use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Options\Option;

/**
 * An https link a user gave, with the one public address its request is sent to, so the name cannot lead to an inner
 * address between the check and the request.
 */
final readonly class PublicLink
{
    /**
     * The https port.
     */
    private const int HTTPS_PORT = 443;

    /**
     * A plain host name, so that this check and curl never read two different hosts in one link.
     */
    private const string HOST_NAME = '/^[a-z0-9-]+(\.[a-z0-9-]+)+$/iD';

    private function __construct(public string $url, private string $host, private string $address) {}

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
        $fields = parse_url($url) ?: [];
        $host = self::plainHttpsHostOf($fields)->getOrThrow(PublicAddressRefused::notPublic($url));

        $addresses = $hosts->addressesOf($host);
        $inner = array_filter($addresses, static fn (string $address): bool => ! self::isPublic($address));

        if ($addresses === [] || $inner !== []) {
            throw PublicAddressRefused::notPublic($url);
        }

        return new self($url, $host, $addresses[0]);
    }

    /**
     * The bare host name of a plain https link, with no login and no port of its own; none for any other link.
     *
     * @param  array<string, mixed>  $fields
     * @return Option<string>
     */
    private static function plainHttpsHostOf(array $fields): Option
    {
        $isHttps = isset($fields['scheme']) && $fields['scheme'] === 'https';
        $hasLogin = isset($fields['user']) || isset($fields['pass']);
        $linkPort = isset($fields['port']) && $fields['port'] !== self::HTTPS_PORT;
        $isPlain = $isHttps && ! $hasLogin && ! $linkPort;

        return Option::fromArraysValue($fields, 'host')->filter(self::isBareName(...))->filter(static fn (): bool => $isPlain);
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

        return "{$this->host}:".self::HTTPS_PORT.":{$address}";
    }

    /**
     * Whether the address lies on the public internet.
     */
    private static function isPublic(string $address): bool
    {
        return filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false;
    }
}
