<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Toolkits\Catalog\CatalogEntrySource;
use Domain\Toolkits\Data\ImageBlockData;
use Domain\Toolkits\Data\ImageChoiceData;
use Domain\Toolkits\Data\ToolkitPlacementData;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Http\Requests\ToolkitEntryRequest;
use Domain\Toolkits\Images\ProfileImageReader;
use Override;
use Spatie\LaravelData\Optional;

/**
 * The images the open toolkit can be put on.
 *
 * @implements PageResolver<ToolkitPlacementData>
 */
final readonly class ToolkitPlacementResolver implements PageResolver
{
    public function __construct(private ToolkitEntryRequest $request, private ProfileImageReader $images) {}

    /**
     * Every image with whether it has the toolkit, and the block to put on one.
     */
    #[Override]
    public function resolve(): ToolkitPlacementData
    {
        $entry = $this->request->record();
        $tree = new CatalogEntrySource()->treeOf([$entry]);
        $isPlaceable = $entry->type->is(EntryType::Toolkit) && ! $tree->isInBase($entry->frozen());
        $images = [];

        if (! $isPlaceable) {
            return ToolkitPlacementData::from(['block' => Optional::create(), 'images' => $images]);
        }

        foreach ($this->images->all() as $named) {
            $images[] = ImageChoiceData::of($named, $entry->key);
        }

        return ToolkitPlacementData::from(['block' => ImageBlockData::ofEntry($entry, $tree), 'images' => $images]);
    }
}
