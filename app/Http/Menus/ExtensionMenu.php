<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Engine\Actors\JournalOwners;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\ExtensionDataReader;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\DomainSwitchData;
use App\Http\Data\ExtensionActionsData;
use App\Http\Data\PageActionData;
use App\Http\Menus\Actions\OpenAddressMenuActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Support\ExtensionActionsReader;
use App\Http\Support\ExtensionSwitchReader;
use Override;

/**
 * The menu of one extension of the list: Open, its switch, its repository and Uninstall, for an owner.
 */
#[ContextMenu(self::KEY)]
final readonly class ExtensionMenu implements LazyMenu
{
    public const string KEY = 'extension';

    public function __construct(
        private JournalOwners $owners,
        private ExtensionActionsReader $actions,
        private ExtensionSwitchReader $switches,
        private ExtensionDataReader $data,
        private ExtensionList $list,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        if (! $this->owners->includes($request->actor)) {
            return new None();
        }

        return Extension::findById($request->subject)->map($this->menuOf(...));
    }

    /**
     * The menu of the extension, its rows counted now.
     */
    private function menuOf(Extension $extension): MenuData
    {
        $counts = $this->data->countsOf([$extension])[$extension->id] ?? [];
        $entry = $this->entryOf($extension);
        $again = $this->actions->lastInstalledOf($extension);
        $actions = $this->actions->of($extension, $counts, $entry->isDefined(), $again);

        return MenuData::forSubject(self::KEY, $extension->id, [
            MenuGroupData::items(self::KEY, $this->itemsOf($extension, $entry)),
            MenuGroupData::items(MenuGroupData::DELETE, self::uninstallItemsOf($actions)),
        ], $actions->forms);
    }

    /**
     * @param  Extension  $extension
     * @return Option<InstalledExtension>
     */
    private function entryOf(Extension $extension): Option
    {
        return Option::fromValue(array_find(
            $this->list->installed(),
            static fn (InstalledExtension $installed): bool => $installed->package === $extension->package,
        ));
    }

    /**
     * @param  Extension  $extension
     * @param  Option<InstalledExtension>  $entry
     * @return list<MenuItemData>
     */
    private function itemsOf(Extension $extension, Option $entry = new None()): array
    {
        $href = route('settings.extensions.show', ['extension' => $extension->id], false);
        $open = PageActionData::visit(__('core.pages.settings.extensions.open'), $href);
        $turn = $this->switches->of($extension, $entry)->map(self::turnOf(...));

        $repository = RepositoryAddress::read($extension->address)->map(
            static fn (RepositoryAddress $address): MenuItemData => MenuItemData::action(
                'repository',
                __('core.pages.settings.extensions.repository'),
                OpenAddressMenuActionData::from(['url' => $address->webAddress()]),
            ),
        );

        return [
            MenuItemData::fromPageActionData($open),
            ...$turn->map(MenuItemData::fromPageActionData(...)),
            ...$repository,
        ];
    }

    /**
     * Turning it on runs at once, turning it off asks first with what stops.
     */
    private static function turnOf(DomainSwitchData $switch): PageActionData
    {
        if (! $switch->isOn) {
            return $switch->action->named(__('core.pages.settings.extensions.turn_on'));
        }

        $lines = implode(' ', [$switch->line, ...$switch->stoppingLines]);

        return $switch->action
            ->named(__('core.pages.settings.extensions.turn_off'))
            ->withConfirm($switch->confirmTitle)
            ->withConfirmLine($lines)
            ->withConfirmLabel($switch->confirmLabel);
    }

    /**
     * @param  ExtensionActionsData  $actions
     * @return list<MenuItemData>
     */
    private static function uninstallItemsOf(ExtensionActionsData $actions): array
    {
        $isUninstall = static fn (PageActionData $button): bool => $button->isDangerous;

        return array_values(array_map(
            MenuItemData::fromPageActionData(...),
            array_filter($actions->buttons, $isUninstall),
        ));
    }
}
