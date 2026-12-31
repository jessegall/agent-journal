<?php

declare(strict_types=1);

namespace Domain\Plugins\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Plugins\Data\CheckCoverageData;
use Domain\Plugins\Enums\CheckoutScope;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Enums\CheckWaitReason;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginFinding;
use Domain\Plugins\Models\PluginRelease;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A manual check run of a plugin in one folder of a project.
 */
#[Generated('resource-shapes')]
final class PluginCheckRunResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $pluginId
     * @param  string  $releaseId
     * @param  string  $projectId
     * @param  Option<string>  $checkoutId
     * @param  string  $actorId
     * @param  int  $grantRevision
     * @param  CheckRunState  $state
     * @param  Option<string>  $claim
     * @param  Option<CarbonImmutable>  $claimedUntil
     * @param  Option<string>  $snapshotFolder
     * @param  Option<string>  $snapshotDigest
     * @param  Option<string>  $head
     * @param  CheckCoverageData  $coverage
     * @param  Option<string>  $reason
     * @param  Option<CarbonImmutable>  $endedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  string  $checkKey
     * @param  CheckTrigger  $trigger
     * @param  CheckoutScope  $checkoutScope
     * @param  Option<CarbonImmutable>  $startedAt
     * @param  int  $filesChecked
     * @param  int  $filesTotal
     * @param  Option<CheckWaitReason>  $waitsFor
     * @param  Option<array<array-key, mixed>>  $snapshotDirty
     * @param  Collection<int, PluginFindingResource>  $findings
     * @param  Option<PluginReleaseResource>  $release
     * @param  Option<PluginResource>  $root
     * @param  int  $findingsCount
     */
    public function __construct(
        public readonly string $id,
        public readonly string $pluginId,
        public readonly string $releaseId,
        public readonly string $projectId,
        public readonly Option $checkoutId,
        public readonly string $actorId,
        public readonly int $grantRevision,
        public readonly CheckRunState $state,
        public readonly Option $claim,
        public readonly Option $claimedUntil,
        public readonly Option $snapshotFolder,
        public readonly Option $snapshotDigest,
        public readonly Option $head,
        public readonly CheckCoverageData $coverage,
        public readonly Option $reason,
        public readonly Option $endedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly string $checkKey,
        public readonly CheckTrigger $trigger,
        public readonly CheckoutScope $checkoutScope,
        public readonly Option $startedAt,
        public readonly int $filesChecked,
        public readonly int $filesTotal,
        public readonly Option $waitsFor,
        public readonly Option $snapshotDirty,
        #[RelatedResourceOf(PluginFinding::class)]
        #[DataCollectionOf(PluginFindingResource::class)]
        public readonly Collection $findings,
        #[RelatedResourceOf(PluginRelease::class)]
        public readonly Option $release,
        #[RelatedResourceOf(Plugin::class)]
        public readonly Option $root,
        public readonly int $findingsCount,
    ) {}
}
