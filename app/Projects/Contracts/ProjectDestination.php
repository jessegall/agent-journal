<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

use App\Projects\Dtos\ProjectOwner;
use App\Projects\Exceptions\ProjectNotChosen;
use PhpOption\Option;

/**
 * Where an entry's create goes: the project its sender chose, else the one selected.
 */
interface ProjectDestination
{
    /**
     * The choice of a may-be-global create that names Global.
     */
    public const string GLOBAL = ProjectOwner::GLOBAL_KEY;

    /**
     * The id of the project a create goes to.
     *
     * @param  Option<string>  $chosen
     *
     * @throws ProjectNotChosen when nothing was chosen and no single project is selected
     */
    public function projectFor(Option $chosen): string;

    /**
     * The id of the project a create goes to when its sender chose none: the one selected.
     *
     * @throws ProjectNotChosen when no single project is selected
     */
    public function selectedProject(): string;

    /**
     * The owner of a may-be-global create: the named or selected owner. With no choice an unassigned agent writes
     * Global.
     *
     * @param  Option<string>  $chosen  a project id or GLOBAL
     *
     * @throws ProjectNotChosen when nothing was chosen and no single project is selected
     */
    public function ownerFor(Option $chosen): ProjectOwner;
}
