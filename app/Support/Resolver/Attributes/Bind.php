<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Resolver\Contracts\ScopeSource;

/**
 * The path of a value in a resolver context's entry, such as the page's number a paged read takes; never an attribute
 * of a class or a parameter (doc 279).
 */
final readonly class Bind implements ScopeSource
{
    /**
     * @param  string  $entry  the entry value the path starts in when it is not what the method is handed
     */
    public function __construct(public string $path = '', public string $entry = '') {}

    /**
     * A value of another entry value than the one handed to the method, such as who is signed in.
     */
    public static function inEntry(string $entry, string $path): self
    {
        return new self($path, $entry);
    }

    /**
     * This bind, naming the given path when it names none.
     */
    public function orNamed(string $path): self
    {
        if (! $this->hasPath()) {
            return new self($path, $this->entry);
        }

        return $this;
    }

    /** @phpstan-assert-if-true !'' $this->path */
    private function hasPath(): bool
    {
        return $this->path !== '';
    }
}
