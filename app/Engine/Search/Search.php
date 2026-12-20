<?php

declare(strict_types=1);

namespace App\Engine\Search;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Options\Option;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Exceptions\SearchRefused;

/**
 * Search across every running domain: asks each domain's provider and gives the records named by the words first.
 */
final readonly class Search
{
    public function __construct(private DomainRegistry $domains) {}

    /**
     * The records that hold the words where the query looks, those whose name holds them first, in the order of the domains.
     *
     * @return list<SearchHit>
     */
    public function find(SearchQuery $query): array
    {
        $this->assertSearched($query);

        if (Option::fromValue(trim($query->words))->isEmpty()) {
            return [];
        }

        $named = [];
        $others = [];

        foreach ($this->domains->domains() as $domain) {
            $provider = $domain->searchProvider();

            if (! self::isAsked($provider->attributes(), $query)) {
                continue;
            }

            foreach ($provider->search($query) as $hit) {
                $hit->isNamed ? $named[] = $hit : $others[] = $hit;
            }
        }

        return array_slice([...$named, ...$others], 0, $query->limit);
    }

    /**
     * The attributes that can be searched, by the type of their record.
     *
     * @return array<string, list<string>>
     */
    public function attributes(): array
    {
        $attributes = [];

        foreach ($this->domains->domains() as $domain) {
            $attributes = [...$attributes, ...$domain->searchProvider()->attributes()];
        }

        return $attributes;
    }

    /**
     * Whether the provider has what the query asks for.
     *
     * @param  array<string, list<string>>  $attributes
     */
    private static function isAsked(array $attributes, SearchQuery $query): bool
    {
        foreach ($query->type as $type) {
            return array_key_exists($type, $attributes);
        }

        return $attributes !== [];
    }

    /**
     * Refuses a type that is not searched, and an attribute its type does not have.
     */
    private function assertSearched(SearchQuery $query): void
    {
        $attributes = $this->attributes();

        foreach ($query->attribute as $attribute) {
            $type = $query->type->getOrThrow(SearchRefused::attributeWithoutType($attribute));
            $offered = $attributes[$type] ?? [];

            if ($offered !== [] && ! in_array($attribute, $offered, true)) {
                throw SearchRefused::unknownAttribute($type, $attribute, $offered);
            }
        }

        foreach ($query->type as $type) {
            if (! array_key_exists($type, $attributes)) {
                throw SearchRefused::unknownType($type, array_keys($attributes));
            }
        }
    }
}
