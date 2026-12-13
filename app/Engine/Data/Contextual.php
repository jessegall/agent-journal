<?php

declare(strict_types=1);

namespace App\Engine\Data;

/**
 * A data class that opens a menu: the shared component that draws it marks its element with the menu's mark.
 */
interface Contextual
{
    /**
     * The mark of the data's menu, such as record/document:42; none for one that has no menu.
     */
    public string|null $contextMenu { get; }
}
