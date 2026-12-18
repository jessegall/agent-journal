<?php

declare(strict_types=1);

namespace Domain\Toolkits\Contracts;

use App\Http\Data\PageLinkData;
use App\Http\Data\WayData;

/**
 * A tab another domain adds to the Toolkits page, with the quick action beside the list that makes its new record.
 */
interface ToolkitsTab
{
    /**
     * The tab, current while the page shown has the route.
     */
    public function tab(string $currentRoute): PageLinkData;

    /**
     * The quick action that makes the tab's new record.
     */
    public function way(): WayData;
}
