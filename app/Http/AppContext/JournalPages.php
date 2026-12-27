<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Domains\NavigationItem;
use App\Enums\Icon;
use App\Http\Support\OwnerCheck;

/**
 * The pages the menu of the journal leads to: its settings, and for an owner its users.
 */
final readonly class JournalPages
{
    public function __construct(private OwnerCheck $owner) {}

    /**
     * The pages the viewer may open, which stand outside the sidebar.
     *
     * @return list<NavigationItem>
     */
    public function all(): array
    {
        $settings = new NavigationItem(
            'settings',
            __('core.app_context.navigation.navigation_of.label.settings'),
            Icon::Settings,
            isInSidebar: false,
        );

        if (! $this->owner->passes()) {
            return [$settings];
        }

        $users = new NavigationItem(
            'users.index',
            __('core.app_context.navigation.navigation_of.label.users'),
            Icon::User,
            isInSidebar: false,
        );

        return [$settings, $users];
    }
}
