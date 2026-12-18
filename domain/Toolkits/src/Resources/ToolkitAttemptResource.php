<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Enums\BuildStatus;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One attempt of a build as it is sent out: its number and status, never its lease, tags or output.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitAttemptResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $toolkitBuildId
     * @param  int  $number
     * @param  string  $release
     * @param  list<string>  $steps
     * @param  list<string>  $artifactRefs
     * @param  BuildStatus  $status
     * @param  int  $droppedBytes
     * @param  int  $droppedLines
     * @param  Carbon  $startedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $leaseHash
     * @param  Option<string>  $leaseUntil
     * @param  Option<string>  $observedTarget
     * @param  Option<string>  $imageDigest
     * @param  Option<string>  $proofDigest
     * @param  Option<string>  $tail
     * @param  Option<string>  $endedAt
     * @param  Option<ToolkitBuildResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $toolkitBuildId,
        public readonly int $number,
        public readonly string $release,
        public readonly array $steps,
        public readonly array $artifactRefs,
        public readonly BuildStatus $status,
        public readonly int $droppedBytes,
        public readonly int $droppedLines,
        public readonly Carbon $startedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $leaseHash = new None(),
        public readonly Option $leaseUntil = new None(),
        public readonly Option $observedTarget = new None(),
        public readonly Option $imageDigest = new None(),
        public readonly Option $proofDigest = new None(),
        public readonly Option $tail = new None(),
        public readonly Option $endedAt = new None(),
        public readonly Option $root = new None(),
    ) {}
}
