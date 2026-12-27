<?php

declare(strict_types=1);

namespace Domain\Plugins\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Plugins\Data\ReviewRemarkData;
use Domain\Plugins\Enums\ReviewStatus;
use Domain\Plugins\Enums\ReviewTime;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * The review of one check of a plugin by an agent, and where it stands.
 */
#[Generated('resource-shapes')]
final class PluginReviewResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $pluginId
     * @param  string  $runId
     * @param  string  $actorId
     * @param  string  $agentActorId
     * @param  string  $inboxId
     * @param  string  $model
     * @param  ReviewTime  $minutes
     * @param  ReviewStatus  $state
     * @param  list<ReviewRemarkData>  $remarks
     * @param  Option<string>  $summary
     * @param  Option<CarbonImmutable>  $endedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<PluginResource>  $root
     * @param  Option<PluginCheckRunResource>  $run
     */
    public function __construct(
        public readonly string $id,
        public readonly string $pluginId,
        public readonly string $runId,
        public readonly string $actorId,
        public readonly string $agentActorId,
        public readonly string $inboxId,
        public readonly string $model,
        public readonly ReviewTime $minutes,
        public readonly ReviewStatus $state,
        #[DataCollectionOf(ReviewRemarkData::class)]
        public readonly array $remarks,
        public readonly Option $summary,
        public readonly Option $endedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Plugin::class)]
        public readonly Option $root,
        #[RelatedResourceOf(PluginCheckRun::class)]
        public readonly Option $run,
    ) {}
}
