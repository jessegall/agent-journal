<?php

declare(strict_types=1);

namespace App\Http\Menus\Contracts;

use App\Engine\Options\Option;
use App\Http\Menus\Data\MenuReferenceData;

/**
 * A data class that opens a menu: the shared component that draws it marks its element with it.
 */
interface Contextual
{
    /**
     * The data's menu; none for one that has no menu.
     *
     * @var Option<MenuReferenceData>
     */
    public Option $contextMenu { get; }
}
