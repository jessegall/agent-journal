<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;

/**
 * Search across every listed domain: it asks each domain's provider and gives back their hits in the order of the
 * domains, at most the limit asked for.
 */
final readonly class Search
{
    public function __construct(private DomainRegistry $domains) {}

    /**
     * The records that match the words, grouped by the domains that offer them.
     *
     * @return list<SearchHit>
     */
    public function find(string $words, int $limit = 20): array
    {
        $trimmed = trim($words);

        if ($trimmed === '') {
            return [];
        }

        $hits = [];

        foreach ($this->domains->domains() as $domain) {
            $hits = [
                ...$hits,
                ...self::hitsOf($domain, $trimmed, $limit - count($hits)),
            ];

            if (count($hits) >= $limit) {
                break;
            }
        }

        return array_slice($hits, 0, $limit);
    }

    /**
     * The hits of one domain for the words.
     *
     * @return list<SearchHit>
     */
    private static function hitsOf(Domain $domain, string $words, int $limit): array
    {
        return $domain->searchProvider()->search($words, $limit);
    }
}
