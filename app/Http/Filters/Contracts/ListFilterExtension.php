<?php

declare(strict_types=1);

namespace App\Http\Filters\Contracts;

use App\Http\Filters\ListFilterGroup;
use App\Http\Support\ListPageAddress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * What one domain adds to the filters of the lists of other domains.
 */
interface ListFilterExtension
{
    /**
     * The groups for a list of these records; empty for records this domain has nothing to say about.
     *
     * @param  Builder<covariant Model>  $records  the records of the list before anything is chosen
     * @param  ListPageAddress  $address
     * @return list<ListFilterGroup>
     */
    public function groupsFor(Builder $records, ListPageAddress $address): array;
}
