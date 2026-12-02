<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

use App\Exceptions\CrossProjectEdge;
use App\Projects\Data\ProjectOwner;

/**
 * A record that belongs to one project or to Global.
 */
interface ProjectOwned
{
    /**
     * The project this record belongs to, or Global.
     */
    public function projectOwner(): ProjectOwner;

    /**
     * Called before this record is joined to the other; passes when both are of one project or the other is Global.
     *
     * @throws CrossProjectEdge
     */
    public function assertSameProjectAs(self $other): void;
}
