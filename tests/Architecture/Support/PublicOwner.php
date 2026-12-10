<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Domains\DomainEntry;

/**
 * A domain or Core, with the namespace it owns.
 */
final readonly class PublicOwner
{
    private const string CORE = 'Core';

    public function __construct(
        public string $name,
        public string $namespace,
    ) {}

    public static function fromDomain(DomainEntry $entry): self
    {
        return new self($entry->name, $entry->namespace);
    }

    public static function core(): self
    {
        return new self(self::CORE, 'App\\');
    }

    public function isCore(): bool
    {
        return $this->name === self::CORE;
    }

    public function ownsName(string $name): bool
    {
        return stripos(ltrim($name, '\\'), rtrim($this->namespace, '\\').'\\') === 0;
    }
}
