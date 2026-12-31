<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Actors\Contracts\Actor;

/**
 * Which pages a user sees: one it does not is closed to that user and out of the menus and the search. Its ReloadSignal
 * names the event groups after which the answers are others.
 */
interface PageVisibility
{
    /**
     * The pages as the viewer sees them; what it takes to answer is read here, once for all pages. Of an owner only
     * showsInMenu is asked.
     */
    public function pagesFor(Actor $viewer): ViewerPages;
}
