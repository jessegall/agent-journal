<?php

declare(strict_types=1);

namespace Domain\Artifacts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Sharing\Enums\LinkDoor;
use Illuminate\Support\Carbon;

#[Generated('resource-shapes')]
final class ArtifactLinkLeaseResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  Option<Carbon>  $leasedUntil
     * @param  Option<string>  $origin
     * @param  Option<LinkDoor>  $door
     * @param  Option<string>  $writerRules
     * @param  Option<string>  $viewerBuild
     * @param  int  $revision
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  int  $oldestSafeCopy
     * @param  int  $oldestSafePlay
     */
    public function __construct(
        public readonly string $id,
        public readonly Option $leasedUntil,
        public readonly Option $origin,
        public readonly Option $door,
        public readonly Option $writerRules,
        public readonly Option $viewerBuild,
        public readonly int $revision,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly int $oldestSafeCopy,
        public readonly int $oldestSafePlay,
    ) {}
}
