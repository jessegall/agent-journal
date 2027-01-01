<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Models\ToolkitBuild;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One attempt of a build as it is sent out: its number and status, never its lease, tags or output.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitAttemptResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $toolkitBuildId
     * @param  int  $number
     * @param  Option<string>  $leaseHash
     * @param  Option<string>  $leaseUntil
     * @param  string  $release
     * @param  Option<string>  $observedTarget
     * @param  list<string>  $steps
     * @param  list<string>  $artifactRefs
     * @param  Option<string>  $imageDigest
     * @param  Option<string>  $proofDigest
     * @param  BuildStatus  $status
     * @param  Option<string>  $tail
     * @param  int  $droppedBytes
     * @param  int  $droppedLines
     * @param  Carbon  $startedAt
     * @param  Option<string>  $endedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $workerConnection
     * @param  Option<string>  $sealDigest
     * @param  Option<string>  $sealPaths
     * @param  Option<ToolkitBuildResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $toolkitBuildId,
        public readonly int $number,
        public readonly Option $leaseHash,
        public readonly Option $leaseUntil,
        public readonly string $release,
        public readonly Option $observedTarget,
        public readonly array $steps,
        public readonly array $artifactRefs,
        public readonly Option $imageDigest,
        public readonly Option $proofDigest,
        public readonly BuildStatus $status,
        public readonly Option $tail,
        public readonly int $droppedBytes,
        public readonly int $droppedLines,
        public readonly Carbon $startedAt,
        public readonly Option $endedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $workerConnection,
        public readonly Option $sealDigest,
        public readonly Option $sealPaths,
        #[RelatedResourceOf(ToolkitBuild::class)]
        public readonly Option $root,
    ) {}
}
