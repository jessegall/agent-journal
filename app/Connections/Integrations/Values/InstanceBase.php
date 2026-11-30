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

    private const array REFUSED_MARKS = [
        '@' => 'a user name',
        '?' => 'a query',
        '#' => 'a fragment',
    ];

    private const string PREFIX_SEGMENT = '#^[A-Za-z0-9._~-]+$#';

    // A repository path names at least its owner and its own name.
    private const int REPOSITORY_SEGMENTS = 2;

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

    /**
     * The canonical address of a repository on this instance: the same scheme, host and port, a path below the
     * instance's own prefix of at least an owner and a name (GitLab's subgroups kept), and nothing an encoding, a
     * credential, a query, a fragment or a step up could hide.
     */
    public function repositoryAt(string $address): string
    {
        $repository = trim($address);

        if (str_contains($repository, '%') || str_contains($repository, '\\')) {
            throw InstanceAddressRefused::malformed('an encoded or ambiguous character');
        }

        $instance = self::fromHttps($repository);
        $prefix = $this->root.'/';

        if (! str_starts_with($instance->root.'/', $prefix)) {
            throw InstanceAddressRefused::otherInstance();
        }

        $path = substr($instance->root, strlen($this->root));

        if (substr_count($path, '/') < self::REPOSITORY_SEGMENTS) {
            throw InstanceAddressRefused::malformed('a path without an owner and a repository');
        }

        return $instance->root;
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

        if ($segments === []) {
            return '';
        }

        return '/'.implode('/', $segments);
    }
}
