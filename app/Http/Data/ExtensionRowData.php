<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Menus\Data\MenuReferenceData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One extension in the list: its name, a line on where it stands, and the page it opens.
 */
#[TypeScript]
final class ExtensionRowData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $line
     * @param  Option<string>  $href  none for one that has no page of its own
     * @param  bool  $isOff
     * @param  Icon|ExtensionIcon  $icon
     * @param  Option<DomainSwitchData>  $switch  none for one the journal does not run
     * @param  ExtensionActionsData  $actions  the buttons of a row of kept data
     * @param  Option<MenuReferenceData>  $menu  the row's menu; none for a row without one
     * @param  Option<ExtensionUpdateData>  $update  none without a newer version
     */
    public function __construct(
        public readonly string $name,
        public readonly string $line,
        public readonly Option $href = new None(),
        public readonly bool $isOff = false,
        public readonly Icon|ExtensionIcon $icon = Icon::Plug,
        public readonly Option $switch = new None(),
        public readonly ExtensionActionsData $actions = new ExtensionActionsData(),
        public readonly Option $menu = new None(),
        public readonly Option $update = new None(),
    ) {}
}
