<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Search\Contracts\SearchProvider;

/**
 * The search provider of a domain with nothing to search: it finds nothing.
 */
final readonly class NothingToSearch implements SearchProvider
{
    public function search(string $words, int $limit): array
    {
        return [];
    }
}
