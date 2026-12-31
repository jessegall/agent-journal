<?php

declare(strict_types=1);

namespace Domain\Plugins\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\PluginProposalStatus;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Models\PluginRelease;
use Illuminate\Support\Carbon;

/**
 * A plugin an agent proposed as others read it.
 */
#[Generated('resource-shapes')]
final class PluginProposalResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $projectId
     * @param  Option<string>  $releaseId
     * @param  PluginSourceType  $sourceType
     * @param  string  $sourceLocation
     * @param  Option<string>  $sourceRevision
     * @param  Option<string>  $commit
     * @param  string  $reason
     * @param  bool  $isReleaseNew
     * @param  PluginProposalStatus  $status
     * @param  Option<string>  $failure
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $replacedByVersion
     * @param  Option<PluginReleaseResource>  $release
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $projectId,
        public readonly Option $releaseId,
        public readonly PluginSourceType $sourceType,
        public readonly string $sourceLocation,
        public readonly Option $sourceRevision,
        public readonly Option $commit,
        public readonly string $reason,
        public readonly bool $isReleaseNew,
        public readonly PluginProposalStatus $status,
        public readonly Option $failure,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $replacedByVersion,
        #[RelatedResourceOf(PluginRelease::class)]
        public readonly Option $release,
    ) {}
}
