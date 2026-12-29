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
     * @param  string  $package
     * @param  string  $key
     * @param  Option<string>  $title
     * @param  string  $address
     * @param  Option<ExtensionFacts>  $facts
     * @param  Option<Carbon>  $dataKeptAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Collection<int, ExtensionVersionResource>  $versions
     */
    public function __construct(
        public readonly string $id,
        public readonly string $addedByActorId,
        public readonly string $package,
        public readonly string $key,
        public readonly Option $title,
        public readonly string $address,
        public readonly Option $facts,
        public readonly Option $dataKeptAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(ExtensionVersion::class)]
        #[DataCollectionOf(ExtensionVersionResource::class)]
        public readonly Collection $versions,
    ) {}
}
