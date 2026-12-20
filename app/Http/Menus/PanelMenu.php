<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;

/**
 * The menu of the panel beside a page, sent with the panel: Close panel, which goes where its close button goes.
 */
#[ContextMenu(self::KEY)]
final readonly class PanelMenu
{
    /**
     * The key.
     */
    public const string KEY = 'panel';

    /**
     * The menu of the panel whose close goes to the address.
     */
    public static function ofPanel(string $panelKey, string $closeLabel, string $closeHref): MenuData
    {
        $close = MenuItemData::fromPageActionData(PageActionData::visit($closeLabel, $closeHref));

        return MenuData::forSubject(self::KEY, $panelKey, [MenuGroupData::items('panel', [$close])]);
    }
}
