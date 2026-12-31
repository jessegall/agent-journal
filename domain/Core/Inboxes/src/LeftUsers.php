<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Override;

/**
 * Gives the users who once took part in the inboxes, themselves or by an actor working for them, and left, each once.
 *
 * @implements ResultFormat<list<string>>
 */
final readonly class LeftUsers implements ResultFormat
{
    /**
     * {@inheritDoc}
     *
     * @return list<string>
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): array
    {
        $kept = array_map(self::usersIn(...), $filters->textsOf($query, 'left_user_ids'));

        return array_values(array_unique(array_merge(...$kept)));
    }

    /**
     * The users one inbox keeps, as its model casts them.
     *
     * @param  mixed  $kept
     * @return list<string>
     */
    private static function usersIn(mixed $kept): array
    {
        if (! is_array($kept)) {
            return [];
        }

        return array_values($kept);
    }
}
