<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Toolkits\Catalog\CatalogueEntrySource;
use Domain\Toolkits\Data\ImageBlockData;
use Domain\Toolkits\Data\ImageChoiceData;
use Domain\Toolkits\Data\ToolkitPositionData;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Http\Requests\ToolkitEntryRequest;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Override;
use Spatie\LaravelData\Optional;

/**
 * The images the open toolkit can be put on.
 *
 * @implements PageResolver<ToolkitPositionData>
 */
final readonly class ToolkitPositionResolver implements PageResolver
{
    public function __construct(private ToolkitEntryRequest $request, private ToolkitChoiceReader $choices) {}

    /**
     * Every image with whether it has the toolkit, and the block to put on one.
     */
    #[Override]
    public function resolve(): ToolkitPositionData
    {
        $entry = $this->request->record();
        $tree = new CatalogueEntrySource()->treeOf([$entry]);

        if ($entry->type->isNot(EntryType::Toolkit) || $tree->isInBase($entry->frozen())) {
            return ToolkitPositionData::from([
                'block' => Optional::create(),
                'images' => [],
            ]);
        }

        $images = [];

        foreach ($this->choices->holders() as $holder) {
            $images[] = ImageChoiceData::of($holder, $entry->key);
        }

        return ToolkitPositionData::from([
            'block' => ImageBlockData::ofEntry($entry, $tree),
            'images' => $images,
        ]);
    }
}
