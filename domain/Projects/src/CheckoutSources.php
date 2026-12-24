<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Docker\Dto\MountSource;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\FolderSourceResolver;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives where the agents' Docker finds the files of the checkout each project was found by, to read them only, by the id
 * of the project. Use it with the filter holdingCheckout.
 *
 * @implements ResultFormat<Collection<string, MountSource>>
 */
final readonly class CheckoutSources implements ResultFormat
{
    public function __construct(private FolderSourceResolver $folderSources) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        /**
         * @var Collection<string, Project> $projects
         */
        $projects = $filters->recordsOf($query);

        return $projects->map($this->sourceOf(...));
    }

    /**
     * Where the files of the checkout are that the project was found by.
     */
    private function sourceOf(Project $project): MountSource
    {
        return $this->folderSources->sourceOf($project->checkouts->sole()->storage->asResource());
    }
}
