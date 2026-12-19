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

    /**
     * Gives each project with the folder it is linked to and the state of its newest copy.
     */
    public function withConnection(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->with(Project::CONNECTION));
    }

    /**
     * Gives each project with the volume that holds its files and whether it can be published.
     */
    public function withRepository(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->with(['readySources', 'link']));
    }
}
