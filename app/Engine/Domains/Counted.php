<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\ResultFormat;
use Closure;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives only how many records fit the filters, as the one value under `total`, and reads none of them.
 *
 * @implements ResultFormat<Collection<string, int<0, max>>>
 */
final readonly class Counted implements ResultFormat
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        return new Collection(['total' => $filters->applyTo($query)->count()]);
    }
}
