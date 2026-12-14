<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One tile of a gallery page: an item of its list with the small preview of its file the tile shows above its label.
 */
#[TypeScript]
final class GalleryTileData extends ListPageItemData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  string|null  $line
     * @param  string  $href
     * @param  Icon  $icon
     * @param  FilePreviewData  $thumbnail
     * @param  string|null  $mark
     * @param  string|null  $markLabel
     * @param  string|null  $contextMenu
     * @param  list<PageActionData>  $actions
     */
    public function __construct(
        string $key,
        string $label,
        string|null $line,
        string $href,
        Icon $icon,
        public readonly FilePreviewData $thumbnail,
        string|null $mark = null,
        string|null $markLabel = null,
        string|null $contextMenu = null,
        array $actions = [],
    ) {
        parent::__construct($key, $label, $line, $href, $icon, $mark, $markLabel, $contextMenu, $actions);
    }
}
