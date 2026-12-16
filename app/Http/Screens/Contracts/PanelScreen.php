<?php

declare(strict_types=1);

namespace App\Http\Screens\Contracts;

use App\Http\Data\PageComponentData;

/**
 * A child page that opens in the panel beside its parent page, drawn there by a component of its own.
 */
interface PanelScreen extends ChildScreen
{
    /**
     * The component that draws the panel.
     */
    public static function panelComponent(): PageComponentData;
}
