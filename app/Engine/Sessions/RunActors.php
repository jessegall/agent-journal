<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\QueryLimit;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives the actor ids of the selected runs, keyed by their subjects.
 *
 * @implements ResultFormat<Collection<string, string>>
 */
final readonly class RunActors implements ResultFormat
{
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        $filters->assertBounded();
        $filters->assertLoadsNothing();

        $runs = $filters->applyTo($query);

        $runs->limit($runs->getQuery()->limit ?? QueryLimit::MOST_RECORDS);

        /**
         * @var Collection<string, string>
         */
        return $runs->toBase()->pluck('actor_id', 'subject');
    }
}
