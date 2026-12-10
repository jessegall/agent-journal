<?php

declare(strict_types=1);

namespace App\Http\Navigation\Contracts;

use App\Http\Navigation\Data\NavigationCountsData;
use App\Http\Navigation\Data\NavigationData;
use Illuminate\Http\Request;

/**
 * What other Core areas use of the Web area's NavigationBuilder.
 *
 * @deprecated
 */
interface NavigationBuilder
{
    /**
     * Every visible counted item's count, by key; a count that fails is logged and left out.
     */
    public function counts(): NavigationCountsData;

    /**
     * The navigation the request's reader sees: its groups and pages.
     */
    public function tree(Request $request): NavigationData;
}
