<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Override;

/**
 * Gives every subject the writers of the messages, or the makers of the inboxes, worked for, each once; nothing for a
 * user, and for a record from before it was kept.
 *
 * @implements ResultFormat<list<string>>
 */
final readonly class KeptWork implements ResultFormat
{
    /**
     * {@inheritDoc}
     *
     * @return list<string>
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): array
    {
        $kept = array_map(self::subjectsIn(...), $filters->textsOf($query, 'work_subjects'));

        return array_values(array_unique(array_merge(...$kept)));
    }

    /**
     * The subjects one record keeps, as its model casts them.
     *
     * @param  mixed  $kept
     * @return list<string>
     */
    private static function subjectsIn(mixed $kept): array
    {
        if (! is_array($kept)) {
            return [];
        }

        return array_values($kept);
    }
}
