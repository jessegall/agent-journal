<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Illuminate\Support\Collection;
use Override;

/**
 * Counts the selected inboxes for each owner.
 *
 * @implements ResultFormat<Collection<string, int>>
 */
final readonly class InboxOwnerCounts implements ResultFormat
{
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        $filters->assertBounded();
        $filters->assertLoadsNothing();

        $selected = $filters->applyTo($query)->reorder()->whereNotNull('owner_actor_id');

        return $selected->selectRaw('owner_actor_id, count(*) as total')->groupBy('owner_actor_id')
            ->toBase()->pluck('total', 'owner_actor_id')->map(static fn (mixed $total): int => (int) $total);
    }
}
