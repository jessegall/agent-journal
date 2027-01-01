<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;

/**
 * A sharedLinkLease as it is sent out.
 */
#[Generated('resource-shapes')]
final class SharedLinkLeaseResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  Option<Carbon>  $leasedUntil
     * @param  Option<string>  $origin
     * @param  Option<string>  $door
     * @param  Option<string>  $viewerBuild
     * @param  Option<string>  $writerRules
     * @param  Option<int>  $oldestSafeCopy
     * @param  Option<array<array-key, mixed>>  $types
     * @param  int  $revision
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly Option $leasedUntil,
        public readonly Option $origin,
        public readonly Option $door,
        public readonly Option $viewerBuild,
        public readonly Option $writerRules,
        public readonly Option $oldestSafeCopy,
        public readonly Option $types,
        public readonly int $revision,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
