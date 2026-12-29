<?php

declare(strict_types=1);

namespace Domain\Artifacts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Artifacts\Enums\ScreenState;
use Illuminate\Support\Carbon;

/**
 * A still screen of a version.
 */
#[Generated('resource-shapes')]
final class ArtifactScreenResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $versionId
     * @param  Option<string>  $claimId
     * @param  string  $name
     * @param  string  $title
     * @param  int  $width
     * @param  int  $height
     * @param  int  $position
     * @param  string  $sourceDigest
     * @param  Option<string>  $rules
     * @param  ScreenState  $state
     * @param  Option<string>  $fileDigest
     * @param  Option<int>  $fileSize
     * @param  Option<array<array-key, mixed>>  $leftOut
     * @param  Option<string>  $reason
     * @param  Option<int>  $tookMs
     * @param  Option<Carbon>  $claimedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  int  $timesGivenBack
     */
    public function __construct(
        public readonly string $id,
        public readonly string $versionId,
        public readonly Option $claimId,
        public readonly string $name,
        public readonly string $title,
        public readonly int $width,
        public readonly int $height,
        public readonly int $position,
        public readonly string $sourceDigest,
        public readonly Option $rules,
        public readonly ScreenState $state,
        public readonly Option $fileDigest,
        public readonly Option $fileSize,
        public readonly Option $leftOut,
        public readonly Option $reason,
        public readonly Option $tookMs,
        public readonly Option $claimedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly int $timesGivenBack,
    ) {}
}
