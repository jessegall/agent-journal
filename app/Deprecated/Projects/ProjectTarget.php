<?php

declare(strict_types=1);

namespace App\Deprecated\Projects;

use App\Deprecated\Projects\Dtos\ProjectOwner;

/**
 * A command that runs inside one project, or Global, and writes a record it owns: the bus checks the sender may write
 * there. A command of any domain implements it beside its own base command.
 *
 * @deprecated
 */
interface ProjectTarget
{
    /**
     * The project, or Global, the written record will belong to.
     */
    public function owner(): ProjectOwner;
}
