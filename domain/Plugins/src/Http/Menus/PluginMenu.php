<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Menus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Plugins\Data\PluginUpdateCheckData;
use Domain\Plugins\Http\Support\PluginActions;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Policies\PluginPolicy;
use Override;

/**
 * The menu of a plugin on its page and in the list.
 */
#[ContextMenu(self::KEY)]
final readonly class PluginMenu implements LazyMenu
{
    private const string KEY = 'plugins.plugin';

    public function __construct(private PluginPolicy $policy) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        if ($this->policy->create($request->actor)->denied()) {
            return new None();
        }

        return Plugin::findById($request->subject)->map(self::forPlugin(...));
    }

    /**
     * The plugin's available actions, with Delete last.
     */
    private static function forPlugin(Plugin $plugin): MenuData
    {
        $groups = [];

        foreach (PluginUpdateCheckData::forPlugin($plugin) as $check) {
            $update = MenuItemData::fromPageActionData($check->action);

            $groups[] = MenuGroupData::items('updates', [$update]);
        }

        $action = PluginActions::deletionOf($plugin);
        $delete = MenuItemData::fromPageActionData($action);

        $groups[] = MenuGroupData::items(MenuGroupData::DELETE, [$delete]);

        return MenuData::forSubject(self::KEY, $plugin->id, $groups);
    }
}
