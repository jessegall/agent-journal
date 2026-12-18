<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Models\ToolkitAttempt;
use Domain\Toolkits\Models\ToolkitProbe;
use Domain\Toolkits\Models\ToolkitSelection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A build as it is sent out: whose choice it builds, its status and version, never its target or lease.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitBuildResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $profileId
     * @param  int  $choiceVersion
     * @param  string  $targetDigest
     * @param  string  $profileName
     * @param  string  $selectionDigest
     * @param  array<string, mixed>  $target
     * @param  BuildStatus  $status
     * @param  int  $version
     * @param  Option<int>  $activeAttempt
     * @param  Option<int>  $publishedAttempt
     * @param  int  $recoveries
     * @param  Option<string>  $queuedAt
     * @param  string  $availability
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Collection<int, ToolkitAttemptResource>  $attempts
     * @param  Collection<int, ToolkitProbeResource>  $probes
     * @param  Option<ToolkitSelectionResource>  $selection
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $profileId,
        public readonly int $choiceVersion,
        public readonly string $targetDigest,
        public readonly string $profileName,
        public readonly string $selectionDigest,
        public readonly array $target,
        public readonly BuildStatus $status,
        public readonly int $version,
        public readonly Option $activeAttempt,
        public readonly Option $publishedAttempt,
        public readonly int $recoveries,
        public readonly Option $queuedAt,
        public readonly string $availability,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(ToolkitAttempt::class)]
        #[DataCollectionOf(ToolkitAttemptResource::class)]
        public readonly Collection $attempts,
        #[RelatedResourceOf(ToolkitProbe::class)]
        #[DataCollectionOf(ToolkitProbeResource::class)]
        public readonly Collection $probes,
        #[RelatedResourceOf(ToolkitSelection::class)]
        public readonly Option $selection,
    ) {}
}
