<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Dtos;

use Spatie\LaravelData\Dto;

/**
 * One page of the sources a caller may search whose key or label starts with a prefix, in binary key order, and
 * the key the next page starts after when there is one.
 *
 * @deprecated
 */
final class DiscoveryPage extends Dto
{
    public const int DEFAULT_SIZE = 10;

    public const int SIZE_LIMIT = 50;

    /**
     * @param  list<DeclaredSearchable>  $sources
     */
    public function __construct(
        public readonly string $prefix,
        public readonly array $sources,
        public readonly string|null $nextAfter = null,
    ) {}

    public function hasMore(): bool
    {
        return $this->nextAfter !== null;
    }
}
