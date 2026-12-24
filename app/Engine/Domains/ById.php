<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\ResultFormat;
use Closure;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives every record that fits the filters, by its id.
 *
 * @implements ResultFormat<Collection<string, mixed>>
 */
final readonly class ById implements ResultFormat
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        return $filters->recordsOf($query)->map($recordOf);
    }
}
