<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * An extension a user looked at, as it is sent out.
 */
#[Generated('resource-shapes')]
final class ExtensionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $addedByActorId
     * @param  Option<string>  $removalApprovedByActorId
     * @param  Option<string>  $installedVersionId
     * @param  string  $package
     * @param  string  $key
     * @param  Option<string>  $title
     * @param  string  $address
     * @param  Option<ExtensionFacts>  $facts
     * @param  Option<Carbon>  $dataKeptAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<Carbon>  $removalApprovedAt
     * @param  Option<Carbon>  $removalUsedAt
     * @param  bool  $removalDeletesData
     * @param  bool  $removalBacksUp
     * @param  Option<string>  $newestCommit
     * @param  Option<string>  $newestVersion
     * @param  Option<Carbon>  $newestLookedAt
     * @param  Option<Carbon>  $newestTriedAt
     * @param  bool  $newestUnreachable
     * @param  Collection<int, ExtensionVersionResource>  $versions
     */
    public function __construct(
        public readonly string $id,
        public readonly string $addedByActorId,
        public readonly Option $removalApprovedByActorId,
        public readonly Option $installedVersionId,
        public readonly string $package,
        public readonly string $key,
        public readonly Option $title,
        public readonly string $address,
        public readonly Option $facts,
        public readonly Option $dataKeptAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $removalApprovedAt,
        public readonly Option $removalUsedAt,
        public readonly bool $removalDeletesData,
        public readonly bool $removalBacksUp,
        public readonly Option $newestCommit,
        public readonly Option $newestVersion,
        public readonly Option $newestLookedAt,
        public readonly Option $newestTriedAt,
        public readonly bool $newestUnreachable,
        #[RelatedResourceOf(ExtensionVersion::class)]
        #[DataCollectionOf(ExtensionVersionResource::class)]
        public readonly Collection $versions,
    ) {}
}
