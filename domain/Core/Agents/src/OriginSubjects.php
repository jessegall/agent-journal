<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Options\Option;
use Closure;
use Override;

/**
 * Gives the subjects in which the selected agents were started.
 *
 * @implements ResultFormat<list<string>>
 */
final readonly class OriginSubjects implements ResultFormat
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): array
    {
        $subjects = $filters->textsOf($query->whereNotNull('origin_subject'), 'origin_subject');

        return array_map(static fn (mixed $subject): string => (string) Option::plainValueOf($subject), $subjects);
    }
}
