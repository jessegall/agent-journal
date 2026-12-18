<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\BuildTargetData;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Models\ToolkitAttempt;
use Domain\Toolkits\Models\ToolkitProbe;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A build as it is sent out: the toolkits it builds, its status and version, never its lease.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitBuildResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $targetDigest
     * @param  string  $selectionDigest
     * @param  BuildTargetData  $target
     * @param  BuildStatus  $status
     * @param  int  $version
     * @param  Option<int>  $activeAttempt
     * @param  Option<int>  $publishedAttempt
     * @param  int  $recoveries
     * @param  Option<string>  $queuedAt
     * @param  string  $availability
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  ToolkitManifestData  $manifest
     * @param  Collection<int, ToolkitAttemptResource>  $attempts
     * @param  Collection<int, ToolkitProbeResource>  $probes
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $targetDigest,
        public readonly string $selectionDigest,
        public readonly BuildTargetData $target,
        public readonly BuildStatus $status,
        public readonly int $version,
        public readonly Option $activeAttempt,
        public readonly Option $publishedAttempt,
        public readonly int $recoveries,
        public readonly Option $queuedAt,
        public readonly string $availability,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly ToolkitManifestData $manifest,
        #[RelatedResourceOf(ToolkitAttempt::class)]
        #[DataCollectionOf(ToolkitAttemptResource::class)]
        public readonly Collection $attempts,
        #[RelatedResourceOf(ToolkitProbe::class)]
        #[DataCollectionOf(ToolkitProbeResource::class)]
        public readonly Collection $probes,
    ) {}
}
