<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Projects\Models\Project;

/**
 * Which projects to read.
 *
 * @extends ResourceFilters<Project>
 */
final readonly class ProjectFilters extends ResourceFilters
{
    /**
     * Every project, the newest first.
     */
    public static function all(): self
    {
        return new self()->inOrder(static fn (ModelQuery $query): ModelQuery => $query->newestNumberFirst());
    }
}
