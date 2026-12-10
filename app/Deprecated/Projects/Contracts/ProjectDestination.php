<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Contracts;

use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\Exceptions\ProjectNotSelected;
use PhpOption\Option;

/**
 * Where an entry's create goes: the project its sender chose, else the one selected.
 *
 * @deprecated
 */
interface ProjectDestination
{
    /**
     * The id of the project a create goes to.
     *
     * @param  Option<string>  $selected
     *
     * @throws ProjectNotSelected when nothing was chosen and no single project is selected
     */
    public function projectFor(Option $selected): string;

    /**
     * The id of the project a create goes to when its sender chose none: the one selected.
     *
     * @throws ProjectNotSelected when no single project is selected
     */
    public function selectedProject(): string;

    /**
     * The owner of a may-be-global create: the named or selected owner. With no choice an unassigned agent writes
     * Global.
     *
     * @param  Option<string>  $selected  a project id or GLOBAL
     *
     * @throws ProjectNotSelected when nothing was chosen and no single project is selected
     */
    public function ownerFor(Option $selected): ProjectOwner;
}
