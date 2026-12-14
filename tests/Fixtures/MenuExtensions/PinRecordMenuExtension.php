<?php

declare(strict_types=1);

namespace Tests\Fixtures\MenuExtensions;

use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Override;

/**
 * Adds Pin to the menu of every record.
 */
final readonly class PinRecordMenuExtension implements MenuExtension
{
    public const string GROUP = 'pins';

    #[Override]
    public static function menuKey(): string
    {
        return 'record';
    }

    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $pin = MenuItemData::action('pin', 'Pin', CopyTextMenuActionData::from(['text' => $request->subject]));

        return $menu->withGroup(MenuGroupData::items(self::GROUP, [$pin]));
    }
}
