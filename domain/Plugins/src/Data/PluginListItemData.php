<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Menus\Data\MenuReferenceData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One plugin in the list: its name and source, the release that counts now, how many projects use it, its last check,
 * and what it waits for, such as Review, with the page that does it.
 */
#[TypeScript]
final class PluginListItemData extends ListPageItemData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Icon  $icon
     * @param  string  $version
     * @param  string  $projects
     * @param  StateLabelData  $state
     * @param  Option<string>  $line
     * @param  Option<string>  $href
     * @param  Option<PluginStepData>  $step  none while the plugin waits for nothing
     * @param  Option<MenuReferenceData>  $contextMenu
     * @param  Option<string>  $updateLabel
     */
    public function __construct(
        string $key,
        string $label,
        Icon $icon,
        public readonly string $version,
        public readonly string $projects,
        public readonly StateLabelData $state,
        Option $line,
        Option $href,
        public readonly Option $step,
        Option $contextMenu,
        public readonly Option $updateLabel,
    ) {
        parent::__construct(key: $key, label: $label, line: $line, icon: $icon, contextMenu: $contextMenu, href: $href);
    }
}
