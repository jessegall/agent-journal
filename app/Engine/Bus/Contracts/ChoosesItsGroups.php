<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

/**
 * An event that joins some of the groups it implements only in some cases, so a page listening to such a group hears
 * only the cases it shows.
 */
interface ChoosesItsGroups
{
    /**
     * Whether this event joins the group this time.
     *
     * @param  class-string  $group
     * @return bool
     */
    public function isInGroup(string $group): bool;
}
