<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Toolkits\Enums\ProbeStatus;
use Domain\Toolkits\Models\ToolkitBuild;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The check of one program as it is sent out: which attempt and program it is and how it ended, never its output.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitProbeResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $toolkitBuildId
     * @param  int  $attemptNumber
     * @param  string  $probeKey
     * @param  bool  $essential
     * @param  string  $tool
     * @param  string  $alias
     * @param  string  $expectedPath
     * @param  Option<string>  $resolvedPath
     * @param  ProbeStatus  $status
     * @param  Option<int>  $exitCode
     * @param  int  $elapsedMs
     * @param  Option<string>  $tail
     * @param  int  $droppedBytes
     * @param  int  $droppedLines
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ToolkitBuildResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $toolkitBuildId,
        public readonly int $attemptNumber,
        public readonly string $probeKey,
        public readonly bool $essential,
        public readonly string $tool,
        public readonly string $alias,
        public readonly string $expectedPath,
        public readonly Option $resolvedPath,
        public readonly ProbeStatus $status,
        public readonly Option $exitCode,
        public readonly int $elapsedMs,
        public readonly Option $tail,
        public readonly int $droppedBytes,
        public readonly int $droppedLines,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(ToolkitBuild::class)]
        public readonly Option $root,
    ) {}
}
