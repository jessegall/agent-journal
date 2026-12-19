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
     * @param  Icon  $icon
     * @param  FilePreviewData  $thumbnail
     * @param  list<PageActionData>  $actions
     * @param  Option<string>  $line
     * @param  Option<string>  $mark
     * @param  Option<string>  $markLabel
     * @param  Option<string>  $contextMenu
     * @param  Option<string>  $href
     */
    public function __construct(
        string $key,
        string $label,
        Icon $icon,
        public readonly FilePreviewData $thumbnail,
        array $actions = [],
        Option $line = new None(),
        Option $mark = new None(),
        Option $markLabel = new None(),
        Option $contextMenu = new None(),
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
