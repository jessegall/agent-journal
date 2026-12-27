<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Projects\Contracts\ProjectBundleContract;
use Domain\Projects\Data\BundleManifestData;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Models\Project;
use Illuminate\Support\Carbon;

/**
 * The bundle information a caller can use without reading the files or the project model.
 */
#[Generated('resource-shapes')]
final class ProjectBundleResource extends JournalResource implements ProjectBundleContract
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  string  $sourceRunId
     * @param  string  $readerRunId
     * @param  Option<string>  $extrasBundleId
     * @param  string  $branch
     * @param  Option<string>  $requestedCommit
     * @param  Option<string>  $commit
     * @param  BundleSource  $source
     * @param  BundleStatus  $status
     * @param  Option<BundleManifestData>  $manifest
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $knownCommit
     * @param  Option<string>  $prepareCommand
     * @param  list<string>  $privatePaths
     * @param  Option<ProjectResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $projectId,
        public readonly string $sourceRunId,
        public readonly string $readerRunId,
        public readonly Option $extrasBundleId,
        public readonly string $branch,
        public readonly Option $requestedCommit,
        public readonly Option $commit,
        public readonly BundleSource $source,
        public readonly BundleStatus $status,
        public readonly Option $manifest,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $knownCommit,
        public readonly Option $prepareCommand,
        public readonly array $privatePaths,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $root,
    ) {}
}
