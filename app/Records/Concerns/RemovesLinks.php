<?php

declare(strict_types=1);

namespace App\Records\Concerns;

use App\Records\Models\Link;
use App\Records\TouchingRecordLinkResolver;
use App\Resolvers\Records\LinkBetweenResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Removes links one at a time, each raising its own fact: every link of some records, or the link between two.
 */
trait RemovesLinks
{
    /**
     * Removes every link to or from the given records, and gives the ids of the links it removed.
     *
     * @param  list<Model>  $records
     * @return list<string>
     */
    private function removeLinksOf(array $records): array
    {
        if ($this->hasNoRecords($records)) {
            return [];
        }

        return $this->removeEachLink(TouchingRecordLinkResolver::forModels($records)->resolve());
    }

    /**
     * Removes the link between the two records, in either direction, and gives the ids of the links it removed.
     *
     * @return list<string>
     */
    private function removeLinksBetween(Model $first, Model $second): array
    {
        return $this->removeEachLink(LinkBetweenResolver::of($first, $second)->resolve());
    }

    /**
     * @param  Collection<int, Link>  $links
     * @return list<string>
     */
    private function removeEachLink(Collection $links): array
    {
        $removedIds = [];

        foreach ($links as $link) {
            $link->remove();
            $removedIds[] = $link->id;
        }

        return $removedIds;
    }

    /**
     * @param  array<array-key, mixed>  $records
     *
     * @phpstan-assert-if-true array{} $records
     */
    private function hasNoRecords(array $records): bool
    {
        return $records === [];
    }
}
