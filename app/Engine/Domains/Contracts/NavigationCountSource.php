<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\NavigationCount;

/**
 * The numbers behind pages of the side navigation, given by the domain that owns them. Its ReloadSignal names the event
 * groups after which they are read again.
 */
interface NavigationCountSource
{
    /**
     * The names of the routes of the pages it gives a number for, each in one source only.
     *
     * @return list<string>
     */
    public function routes(): array;

    /**
     * The numbers the viewer sees, by the name of the page's route; all pages are read in this one call.
     *
     * @param  Actor  $viewer
     * @return array<string, NavigationCount>
     */
    public function countsFor(Actor $viewer): array;
}
