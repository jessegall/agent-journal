<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\ReloadSignalReader;
use Illuminate\Pagination\LengthAwarePaginator;
use Override;

/**
 * One page of another domain's records, which that domain's API already searched, filtered and paged.
 *
 * @template TRecord of object
 *
 * @implements ListSource<TRecord>
 */
final readonly class FinishedPage implements ListSource
{
    /**
     * @param  LengthAwarePaginator<int, covariant TRecord>  $page
     */
    public function __construct(private LengthAwarePaginator $page) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paginate(int $size, callable $filter): LengthAwarePaginator
    {
        return $this->page;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lastChanged(int $most, callable $filter): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function count(callable $filter): Option
    {
        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function records(): Option
    {
        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ownerColumn(): Option
    {
        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tallies(array $columns, callable $filter): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function firstOfEach(GroupSliceTable $slices, callable $filter): array
    {
        return $slices->emptyGroups();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(ReloadSignalReader $signals): array
    {
        return [];
    }

    /**
     * The API took the words itself.
     */
    #[Override]
    public function isSearchable(): bool
    {
        return true;
    }
}
