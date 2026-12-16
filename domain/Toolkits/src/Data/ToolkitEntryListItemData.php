<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Http\Data\ListPageItemData;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A toolkit or a tool in the list: its name with the commands it gives under it, and in how many images it is.
 */
#[TypeScript]
final class ToolkitEntryListItemData extends ListPageItemData
{
    /**
     * Where the entry is now, such as In the base image or 2 uses.
     */
    public string $usage = '';

    /**
     * The toolkit as a block to put on an image; none for a tool, or a toolkit that changes nothing on one.
     */
    public ImageBlockData|Optional $block;

    /**
     * The item with the block it puts on an image.
     */
    public function withBlock(ImageBlockData $block): self
    {
        return clone ($this, ['block' => $block]);
    }

    /**
     * The item with the words for where the entry is now.
     */
    public function withUsage(string $usage): self
    {
        return clone ($this, ['usage' => $usage]);
    }
}
