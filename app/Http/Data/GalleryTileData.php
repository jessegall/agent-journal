<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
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
     * @param  Icon  $icon
     * @param  FilePreviewData  $thumbnail
     * @param  string|null  $mark
     * @param  string|null  $markLabel
     * @param  string|null  $contextMenu
     * @param  list<PageActionData>  $actions
     * @param  Option<string>  $href
     */
    public function __construct(
        string $key,
        string $label,
        string|null $line,
        Icon $icon,
        public readonly FilePreviewData $thumbnail,
        string|null $mark = null,
        string|null $markLabel = null,
        string|null $contextMenu = null,
        array $actions = [],
        Option $href = new None(),
    ) {
        parent::__construct(
            key: $key,
            label: $label,
            line: $line,
            icon: $icon,
            mark: $mark,
            markLabel: $markLabel,
            contextMenu: $contextMenu,
            actions: $actions,
            href: $href,
        );
    }
}
