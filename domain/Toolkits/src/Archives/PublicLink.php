<?php

declare(strict_types=1);

namespace Domain\Toolkits\Archives;

use Domain\Toolkits\Exceptions\ArchiveRefused;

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

    private function __construct(public string $url, private string $host, private string $address) {}

    /**
     * The link with its address; refused when it is not https, holds a login or a port of its own, or leads to any address
     * that is not public.
     *
     * @param  string  $url
     * @param  DnsHostResolver  $hosts
     * @return self
     *
     * @throws ArchiveRefused
     */
    public static function of(string $url, DnsHostResolver $hosts): self
    {
        $fields = parse_url($url) ?: [];
        $host = $fields['host'] ?? '';

        if (! self::isPlainHttps($fields, $host)) {
            throw ArchiveRefused::notPublic();
        }

        $addresses = $hosts->addressesOf($host);
        $inner = array_filter($addresses, static fn (string $address): bool => ! self::isPublic($address));

        if ($addresses === [] || $inner !== []) {
            throw ArchiveRefused::notPublic();
        }

        return new self($url, $host, $addresses[0]);
    }

    /**
     * Whether the link is a plain https link to a bare host name, with no login and no port of its own.
     *
     * @param  array<string, mixed>  $fields
     * @param  string  $host
     * @return bool
     */
    private static function isPlainHttps(array $fields, string $host): bool
    {
        $isHttps = ($fields['scheme'] ?? '') === 'https';
        $hasLogin = isset($fields['user']) || isset($fields['pass']);
        $linkPort = isset($fields['port']) && $fields['port'] !== self::HTTPS_PORT;
        $isBareName = preg_match(self::HOST_NAME, (string) $host) === 1;

        return $isHttps && ! $hasLogin && ! $linkPort && $isBareName;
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
