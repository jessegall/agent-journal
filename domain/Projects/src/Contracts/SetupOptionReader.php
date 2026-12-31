<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Http\Pages\Setups\Data\SetupOptionData;
use Domain\Projects;
use Illuminate\Container\Attributes\Bind;

/**
 * Reads the ways to connect a project from every domain that offers one, in the order the domains are enabled.
 */
#[Bind(Projects\SetupOptionReader::class)]
interface SetupOptionReader
{
    /**
     * The card of every way in the setup.
     *
     * @return list<SetupOptionData>
     */
    public function options(): array;

    /**
     * The card of every way in the add project dialog.
     *
     * @return list<SetupOptionData>
     */
    public function dialogOptions(): array;

    /**
     * The cards of the add project dialog: the user's own terminal where it can connect, and Docker.
     *
     * @return list<SetupOptionData>
     */
    public function addProjectOptions(): array;

    /**
     * The card of every way to bring code to Docker.
     *
     * @return list<SetupOptionData>
     */
    public function codeOptions(): array;

    /**
     * The ways to add a project a list of projects to start in ends with, which it does not offer already.
     *
     * @return list<SetupOption>
     */
    public function projectListWays(): array;
}
