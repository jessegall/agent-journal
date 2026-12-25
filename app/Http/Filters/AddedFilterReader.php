<?php

declare(strict_types=1);

namespace App\Http\Filters;

use App\Engine\Domains\Contracts\Journal;
use App\Http\Filters\Contracts\ListFilterExtension;
use App\Http\Support\ListPageAddress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads the filters the enabled domains add to a list of another domain.
 */
final readonly class AddedFilterReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The groups for a list of these records, in the order the domains are enabled.
     *
     * @param  Builder<covariant Model>  $records
     * @param  ListPageAddress  $address
     * @return list<ListFilterGroup>
     */
    public function groupsFor(Builder $records, ListPageAddress $address): array
    {
        $groups = [];

        foreach ($this->journal->extensions()->implementing(ListFilterExtension::class)->make() as $extension) {
            array_push($groups, ...$extension->groupsFor(clone $records, $address));
        }

        return $groups;
    }
}
