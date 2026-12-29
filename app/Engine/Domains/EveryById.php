<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\ResultFormat;
use Closure;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives every record that fits the filters, by its id, however many there are: read in parts, for who has to see all.
 *
 * @implements ResultFormat<Collection<string, mixed>>
 */
final readonly class EveryById implements ResultFormat
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        return $filters->everyRecordOf($query)->map($recordOf);
    }
}
