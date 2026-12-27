<?php

declare(strict_types=1);

namespace Domain\Plugins\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\PluginStatus;
use Domain\Plugins\Models\FindingTask;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginDashboard;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A plugin of the journal, as other domains read it.
 */
#[Generated('resource-shapes')]
final class PluginResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $key
     * @param  string  $source
     * @param  PluginStatus  $status
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Collection<int, PluginCheckRunResource>  $checkRuns
     * @param  Collection<int, PluginDashboardResource>  $dashboards
     * @param  Collection<int, FindingTaskResource>  $findingTasks
     * @param  Option<PluginCheckRunResource>  $newestCheckRun
     * @param  Collection<int, ProjectPluginResource>  $projectPlugins
     * @param  Collection<int, PluginReleaseResource>  $releases
     * @param  Collection<int, PluginReviewResource>  $reviews
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $key,
        public readonly string $source,
        public readonly PluginStatus $status,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(PluginCheckRun::class)]
        #[DataCollectionOf(PluginCheckRunResource::class)]
        public readonly Collection $checkRuns,
        #[RelatedResourceOf(PluginDashboard::class)]
        #[DataCollectionOf(PluginDashboardResource::class)]
        public readonly Collection $dashboards,
        #[RelatedResourceOf(FindingTask::class)]
        #[DataCollectionOf(FindingTaskResource::class)]
        public readonly Collection $findingTasks,
        #[RelatedResourceOf(PluginCheckRun::class)]
        public readonly Option $newestCheckRun,
        #[RelatedResourceOf(ProjectPlugin::class)]
        #[DataCollectionOf(ProjectPluginResource::class)]
        public readonly Collection $projectPlugins,
        #[RelatedResourceOf(PluginRelease::class)]
        #[DataCollectionOf(PluginReleaseResource::class)]
        public readonly Collection $releases,
        #[RelatedResourceOf(PluginReview::class)]
        #[DataCollectionOf(PluginReviewResource::class)]
        public readonly Collection $reviews,
    ) {}
}
