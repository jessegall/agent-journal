<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Engine\Data\JournalData;
use App\Http\Data\CreationFormData;
use App\Http\Menus\Data\MenuGroupData;

/**
 * A page's data: every prop it sends is one of its properties, filled from the container and its resolvers, and it
 * names the Inertia component that draws it.
 */
abstract class PageObject extends JournalData
{
    /**
     * The Inertia component that draws the page, from its owner's pages folder.
     */
    abstract public function component(): string;

    /**
     * The groups the page adds to its menu, such as its new records, views and filters; none by default.
     *
     * @return list<MenuGroupData>
     */
    public function menuGroups(): array
    {
        return [];
    }

    /**
     * The forms the actions of the page's menu open; none by default.
     *
     * @return list<CreationFormData>
     */
    public function menuForms(): array
    {
        return [];
    }
}
