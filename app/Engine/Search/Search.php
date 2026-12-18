<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Options\Option;

/**
 * Search across every listed domain: queries each domain's provider and returns their hits in the order of the domains,
 * at most the limit given.
 */
final readonly class Search
{
    public function __construct(private DomainRegistry $domains) {}

    /**
     * The records that match the words, grouped by the domains that offer them.
     *
     * @param  string  $words
     * @param  int  $limit
     * @return list<SearchHit>
     */
    public function find(string $words, int $limit = 20): array
    {
        $trimmed = trim($words);

        if (Option::fromValue($trimmed)->isEmpty()) {
            return [];
        }

        $hits = $this->hitsAcrossDomains($trimmed, $limit);

        return array_slice($hits, 0, $limit);
    }

    /**
     * The hits of each enabled domain in turn, until the limit is reached.
     *
     * @param  string  $words
     * @param  int  $limit
     * @return list<SearchHit>
     */
    private function hitsAcrossDomains(string $words, int $limit): array
    {
        $hits = [];

        foreach ($this->domains->domains() as $domain) {
            $hits = [
                ...$hits,
                ...self::hitsOf($domain, $words, $limit - count($hits)),
            ];

            if ($this->hasEnoughHits($hits, $limit)) {
                break;
            }
        }

        return $hits;
    }

    /**
     * The hits of one domain for the words.
     *
     * @param  Domain  $domain
     * @param  string  $words
     * @param  int  $limit
     * @return list<SearchHit>
     */
    private static function hitsOf(Domain $domain, string $words, int $limit): array
    {
        return $domain->searchProvider()->search($words, $limit);
    }

    /**
     * Whether the hits reach the most the search gives back.
     *
     * @param  array<array-key, mixed>  $hits
     * @param  int  $limit
     * @return bool
     */
    private function hasEnoughHits(array $hits, int $limit): bool
    {
        return count($hits) >= $limit;
    }
}
