<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Menus;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Plugins\Data\DashboardTabData;
use Domain\Plugins\Http\Support\ChatDashboardFinder;
use Domain\Plugins\Http\Support\ChatDashboardLocation;
use Override;

/**
 * Adds the dashboards of the projects the agents of a chat work in to the menu of the chat, one line for each plugin.
 */
#[ExtendsMenu(ChatMenu::KEY)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DashboardChatMenuExtension implements MenuExtension
{
    public function __construct(private InboxesApi $inboxes, private ChatDashboardFinder $dashboards) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $filters = InboxFilters::all()->withMembers()->only($request->subject);

        foreach ($this->inboxes->findFirst($filters) as $inbox) {
            $location = new ChatDashboardLocation($inbox, $this->dashboards);
            $tabs = DashboardTabData::listOf($this->dashboards->choicesIn($inbox), $location);

            if ($tabs !== []) {
                return $menu->withGroup(MenuGroupData::ofActions('dashboards', array_map(self::openingOf(...), $tabs)));
            }
        }

        return $menu;
    }

    /**
     * Opens the dashboard beside the chat.
     */
    private static function openingOf(DashboardTabData $dashboard): PageActionData
    {
        return PageActionData::visit($dashboard->label, $dashboard->href)->withIcon(Icon::Dashboard);
    }
}
