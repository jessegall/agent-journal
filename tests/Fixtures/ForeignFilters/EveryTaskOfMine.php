<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignFilters;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Filters for tasks that somebody else than the domain of the tasks made up.
 *
 * @extends ResourceFilters<Task>
 */
final readonly class EveryTaskOfMine extends ResourceFilters
{
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->limit(5));
    }
}
