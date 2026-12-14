<?php

declare(strict_types=1);

namespace Tests\Fixtures\MenuExtensions;

use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use Override;

/**
 * Adds an empty group to the menu of a chat message, a menu of another key than a record's.
 */
final readonly class PinMessageMenuExtension implements MenuExtension
{
    #[Override]
    public static function menuKey(): string
    {
        return 'chat.message';
    }

    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        return $menu->withGroup(MenuGroupData::items('message-pins', []));
    }
}
