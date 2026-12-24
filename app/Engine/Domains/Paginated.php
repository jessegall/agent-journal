<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\ResultFormat;
use Closure;
use Illuminate\Pagination\LengthAwarePaginator;
use Override;

/**
 * Gives one page of the records that fit the filters, the page the address names, with its pager.
 *
 * @implements ResultFormat<LengthAwarePaginator<int, mixed>>
 */
final readonly class Paginated implements ResultFormat
{
    public function __construct(private int $size) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): LengthAwarePaginator
    {
        return $filters->applyTo($query)->paginate($this->size)->through($recordOf);
    }
}
