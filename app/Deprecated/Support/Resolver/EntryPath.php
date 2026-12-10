<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver;

use App\Deprecated\Support\Resolver\Contracts\ScopeSource;

/**
 * The path of a value in a resolver context's entry, such as the page's number a paged read takes; never an attribute
 * of a class or a parameter (doc 279).
 *
 * @deprecated
 */
final readonly class EntryPath implements ScopeSource
{
    /**
     * @param  string  $entry  the entry value the path starts in when it is not what the method is handed
     */
    public function __construct(public string $path = '', public string $entry = '') {}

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
