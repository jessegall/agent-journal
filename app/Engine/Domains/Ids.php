<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\ResultFormat;
use Closure;
use Override;

/**
 * Gives only the ids of the records that fit the filters, and builds no record.
 *
 * @implements ResultFormat<list<string>>
 */
final readonly class Ids implements ResultFormat
{
    /**
     * {@inheritDoc}
     *
     * @return list<string>
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): array
    {
        return $filters->textsOf($query, $query->getModel()->getKeyName());
    }
}
