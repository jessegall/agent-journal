<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Override;

/**
 * Gives every subject the writers of the messages worked for, each once; nothing for one of a user, and for one from
 * before messages kept it.
 *
 * @implements ResultFormat<list<string>>
 */
final readonly class WorkSubjects implements ResultFormat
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
     * The subjects one message keeps, as its model casts them.
     *
     * @return list<string>
     */
    private static function subjectsIn(mixed $kept): array
    {
        return is_array($kept) ? array_values($kept) : [];
    }
}
