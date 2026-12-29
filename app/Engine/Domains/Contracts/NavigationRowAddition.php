<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\NavigationRow;
use App\Engine\Domains\NavigationRowAdditions;

/**
 * What a domain adds to the rows another source puts in the side navigation, such as the loans under each shelf. Its
 * ReloadSignal names the event groups after which the rows are read again.
 */
interface NavigationRowAddition
{
    /**
     * The key of the source whose rows it adds to.
     */
    public function key(): string;

    /**
     * What it adds to these rows, naming each row by its place among them.
     *
     * @param  Actor  $viewer
     * @param  list<NavigationRow>  $rows  those of the source that show
     * @return NavigationRowAdditions
     */
    public function additionsFor(Actor $viewer, array $rows): NavigationRowAdditions;
}
