<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\ReaderStateData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the page of an image shows and changes in place: its name and build state with a line of facts, the records
 * that use it, its toolkits and what changed since its last Build, why its last build failed, the catalogue to add
 * from, and where each change, the Build, a retry and a new tool are sent.
 */
#[TypeScript]
final class ImagePageData extends JournalData
{
    /**
     * @param  string  $name
     * @param  ReaderStateData  $state
     * @param  string  $facts
     * @param  list<string>  $usedBy
     * @param  list<ImageToolkitData>  $toolkits
     * @param  list<string>  $changes  each toolkit added or taken out since the last Build, as + or − and its name
     * @param  bool  $canBuild
     * @param  bool  $isBuilding
     * @param  list<CatalogueGroupData>  $catalogue
     * @param  string  $updateHref
     * @param  string  $buildHref
     * @param  string  $customToolHref
     * @param  Option<string>  $failure
     * @param  Option<string>  $retryHref
     */
    public function __construct(
        public readonly string $name,
        public readonly ReaderStateData $state,
        public readonly string $facts,
        public readonly array $usedBy,
        #[DataCollectionOf(ImageToolkitData::class)]
        public readonly array $toolkits,
        public readonly array $changes,
        public readonly bool $canBuild,
        public readonly bool $isBuilding,
        #[DataCollectionOf(CatalogueGroupData::class)]
        public readonly array $catalogue,
        public readonly string $updateHref,
        public readonly string $buildHref,
        public readonly string $customToolHref,
        public readonly Option $failure = new None(),
        public readonly Option $retryHref = new None(),
    ) {}
}
