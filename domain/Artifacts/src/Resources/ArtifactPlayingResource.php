<?php

declare(strict_types=1);

namespace Domain\Artifacts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Artifacts\Enums\ScreenState;
use Illuminate\Support\Carbon;

/**
 * The playing file of a version.
 */
#[Generated('resource-shapes')]
final class ArtifactPlayingResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $versionId
     * @param  Option<string>  $claimId
     * @param  ScreenState  $state
     * @param  Option<string>  $rules
     * @param  Option<string>  $fileDigest
     * @param  Option<int>  $fileSize
     * @param  Option<string>  $reason
     * @param  Option<Carbon>  $claimedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $versionId,
        public readonly Option $claimId,
        public readonly ScreenState $state,
        public readonly Option $rules,
        public readonly Option $fileDigest,
        public readonly Option $fileSize,
        public readonly Option $reason,
        public readonly Option $claimedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
