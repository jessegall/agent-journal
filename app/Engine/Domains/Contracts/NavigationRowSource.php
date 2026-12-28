<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\NavigationRow;

/**
 * Rows of the side navigation that a domain makes of its own records, such as the shelves of a warehouse. Its ReloadSignal
 * names the event groups after which they are read again.
 */
interface NavigationRowSource
{
    /**
     * What names the rows in the navigation. The name of the domain comes first, as in box-labels.shelves.
     */
    public function key(): string;

    /**
     * The rows the viewer may see, in the order they show. The navigation shows the first of them, at most
     * NavigationRow::LIMIT, so one more than that is all there is to read.
     *
     * @param  Actor  $viewer
     * @return list<NavigationRow>
     */
    public function rowsFor(Actor $viewer): array;

    /**
     * The name of the route of the page with every one of them, where the last row leads when there are more than show.
     */
    public function listRoute(): string;
}
