<?php

declare(strict_types=1);

namespace Tests\Fixtures\NestedClosures;

/**
 * Closures that read inside out, beside a private method passed on and a closure of one level.
 */
final class GrammarService
{
    /**
     * @param  list<string>  $owners
     */
    public function __construct(private array $owners) {}

    public function hasKeptOwner(string $class): bool
    {
        $owns = fn (string $owner) => str_starts_with($class, $owner);

        return array_any($this->owners, $owns);
    }

    public function nested(): callable
    {
        return fn (string $class): bool => array_any($this->owners, fn (string $owner) => str_starts_with($class, $owner));
    }

    public function hasLoopedOwner(string $class): bool
    {
        return $class === '' || array_any($this->owners, fn (string $owner) => str_starts_with($class, $owner));
    }

    public function hasOwnerByName(string $class): bool
    {
        return $class === '' || $this->hasOwner($class);
    }

    public function passedOn(): callable
    {
        return $this->canName(...);
    }

    public function hasOwner(string $class): bool
    {
        return array_any($this->owners, fn (string $owner) => str_starts_with($class, $owner));
    }

    private function canName(string $class): bool
    {
        return $this->hasOwner($class);
    }
}
