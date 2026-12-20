<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionData;
use App\Http\Enums\IconStatus;
use App\Http\Menus\Data\MenuReferenceData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One tile of a gallery page: an item of its list with the small preview of its file the tile shows above its label.
 */
#[TypeScript]
final class FileTileData extends ListPageItemData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Icon  $icon
     * @param  FilePreviewData  $thumbnail
     * @param  list<PageActionData>  $actions
     * @param  Option<string>  $line
     * @param  Option<IconStatus>  $iconStatus
     * @param  Option<string>  $iconStatusLabel
     * @param  Option<MenuReferenceData>  $contextMenu
     * @param  Option<string>  $href
     */
    public function __construct(
        string $key,
        string $label,
        Icon $icon,
        public readonly FilePreviewData $thumbnail,
        array $actions,
        Option $line,
        Option $iconStatus,
        Option $iconStatusLabel,
        Option $contextMenu,
        Option $href,
    ) {
        parent::__construct(
            key: $key,
            label: $label,
            line: $line,
            icon: $icon,
            iconStatus: $iconStatus,
            iconStatusLabel: $iconStatusLabel,
            contextMenu: $contextMenu,
            actions: $actions,
            href: $href,
        );
    }
}
