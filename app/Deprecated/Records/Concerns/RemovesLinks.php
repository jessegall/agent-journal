<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Concerns;

use App\Deprecated\Records\Models\Link;
use App\Deprecated\Records\TouchingRecordLinkResolver;
use App\Deprecated\Resolvers\Records\LinkBetweenResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Finds the links a handler removes: every link of some records, or the link between two.
 *
 * @deprecated
 */
trait RemovesLinks
{
    /**
     * The ids of every link to or from the given records.
     *
     * @param  list<Model>  $records
     * @return list<string>
     */
    private function linkIdsOf(array $records): array
    {
        if ($records === []) {
            return [];
        }

        return $this->idsOf(TouchingRecordLinkResolver::forModels($records)->resolve());
    }

    /**
     * The ids of the links between the two records, in either direction.
     *
     * @return list<string>
     */
    private function linkIdsBetween(Model $first, Model $second): array
    {
        return $this->idsOf(LinkBetweenResolver::of($first, $second)->resolve());
    }

    /**
     * @param  Collection<int, Link>  $links
     * @return list<string>
     */
    private function idsOf(Collection $links): array
    {
        return array_values($links->pluck('id')->all());
    }
}
