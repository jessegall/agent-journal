<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Override;

/**
 * Gives the subjects of the selected runs without loading the runs themselves.
 *
 * @implements ResultFormat<list<string>>
 */
final readonly class RunSubjects implements ResultFormat
{
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): array
    {
        return $filters->textsOf($query, 'subject');
    }
}
