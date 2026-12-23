<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\ReaderStateData;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Toolkits\Data\Builders\ImagePageDataBuilder;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the page of an image shows and changes in place: its state, the records that use it, its toolkits and what
 * changed since its last Build, its last test of a tool, the catalogue to add from, and where each change is sent.
 */
#[Buildable]
#[TypeScript]
final class ImagePageData extends JournalData
{
    use ImagePageDataBuilder;

    /**
     * @param  string  $name
     * @param  ReaderStateData  $state
     * @param  string  $facts
     * @param  list<string>  $usedBy
     * @param  list<ImageToolkitData>  $toolkits
     * @param  list<string>  $changes  each toolkit added or taken out since the last Build, as + or − and its name
     * @param  list<string>  $builtKeys  the keys of the toolkits of the last Build, which Undo puts back
     * @param  bool  $canBuild
     * @param  bool  $isBuilding
     * @param  list<CatalogueGroupData>  $catalogue
     * @param  string  $updateHref
     * @param  string  $buildHref
     * @param  string  $saveToolHref
     * @param  string  $testToolHref
     * @param  MenuReferenceData  $contextMenu
     * @param  Option<string>  $failure
     * @param  Option<string>  $retryHref
     * @param  Option<CustomToolData>  $failedTool  the custom tool to edit after the failed build
     * @param  Option<ImageTestData>  $test
     */
    public function __construct(
        public readonly string $name,
        public readonly ReaderStateData $state,
        public readonly string $facts,
        public readonly array $usedBy,
        #[DataCollectionOf(ImageToolkitData::class)]
        public readonly array $toolkits,
        public readonly array $changes,
        public readonly array $builtKeys,
        public readonly bool $canBuild,
        public readonly bool $isBuilding,
        #[DataCollectionOf(CatalogueGroupData::class)]
        public readonly array $catalogue,
        public readonly string $updateHref,
        public readonly string $buildHref,
        public readonly string $saveToolHref,
        public readonly string $testToolHref,
        public readonly MenuReferenceData $contextMenu,
        public readonly Option $failure,
        public readonly Option $retryHref,
        public readonly Option $failedTool,
        public readonly Option $test,
    ) {}
}
