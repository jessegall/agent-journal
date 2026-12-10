<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Stored;

/**
 * One retained position of a search as the cache keeps it: the state it resumes from, and once it has answered, the
 * page it produced and the position that follows it.
 *
 * @deprecated
 */
final readonly class StoredSearchPosition
{
    public function __construct(
        public string $state,
        public string|null $page = null,
        public string|null $successor = null,
    ) {}

    public function replied(string $page, string $successor): self
    {
        return new self($this->state, $page, $successor);
    }
}
