<?php

declare(strict_types=1);

namespace Tests\Fixtures\VariadicIds;

/**
 * A ledger whose methods take ids in every shape the variadic ids rule judges.
 */
final class Ledger
{
    /**
     * @param  list<string>  $entryIds
     */
    public function __construct(public readonly array $entryIds) {}

    /**
     * @param  list<string>  $ids
     */
    public function plainList(array $ids): int
    {
        return count($ids);
    }

    /**
     * @param  string|list<string>  $entryIds
     */
    public function listOrOne(array|string $entryIds): bool
    {
        return $entryIds !== [];
    }

    public function variadicStrings(string ...$ids): int
    {
        return count($ids);
    }

    /**
     * @param  string|list<string>  ...$ids
     */
    public function variadicIds(array|string ...$ids): int
    {
        return count($ids);
    }

    /**
     * @param  string|iterable<string>  ...$entryIds
     */
    public function iterableVariadic(string|iterable ...$entryIds): int
    {
        return count($entryIds);
    }

    /**
     * @param  list<string>  $entryIds
     * @param  list<string>  $accountIds
     */
    public function twoLists(array $entryIds, array $accountIds): int
    {
        return count($entryIds) + count($accountIds);
    }

    public function oneId(string $entryId): string
    {
        return $entryId;
    }
}
