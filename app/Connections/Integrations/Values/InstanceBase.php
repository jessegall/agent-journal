<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Values;

use App\Connections\Exceptions\InstanceAddressRefused;

/**
 * The canonical https root of one service installation: a lowercase host, a port only when it is not 443, and the
 * installation's path prefix without its closing slash, such as https://dev.example.org/tools/gitlab.
 */
final readonly class InstanceBase
{
    private const string HOST = '~^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)*$~';

    private const array REFUSED_MARKS = ['@' => 'a user name', '?' => 'a query', '#' => 'a fragment'];

    private const string PREFIX_SEGMENT = '#^[A-Za-z0-9._~-]+$#';

    private function __construct(public string $root) {}

    public static function fromHttps(string $address): self
    {
        $parts = parse_url(trim($address));

        if ($parts === false || ($parts['scheme'] ?? '') !== 'https' || ! isset($parts['host'])) {
            throw InstanceAddressRefused::notHttps();
        }

        // A user, query or fragment is refused even when empty, so the address cannot carry one in any spelling.
        foreach (self::REFUSED_MARKS as $mark => $what) {
            if (str_contains($address, $mark)) {
                throw InstanceAddressRefused::malformed($what);
            }
        }

        $host = strtolower($parts['host']);

        if (preg_match(self::HOST, $host) !== 1) {
            throw InstanceAddressRefused::malformed('a host name that is not plain');
        }

        $port = isset($parts['port']) && $parts['port'] !== 443 ? ":{$parts['port']}" : '';

        return new self("https://{$host}{$port}".self::prefixOf($parts['path'] ?? ''));
    }

    public function equals(self $other): bool
    {
        return $this->root === $other->root;
    }

    private static function prefixOf(string $path): string
    {
        $segments = array_values(array_filter(explode('/', $path), fn (string $segment) => $segment !== ''));

        foreach ($segments as $segment) {
            if ($segment === '.' || $segment === '..' || preg_match(self::PREFIX_SEGMENT, $segment) !== 1) {
                throw InstanceAddressRefused::malformed('a path segment that is not plain');
            }
        }

        return $segments === [] ? '' : '/'.implode('/', $segments);
    }
}
