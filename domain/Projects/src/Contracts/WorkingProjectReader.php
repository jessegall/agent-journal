<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Projects;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the project an agent or a run works in now, and the checkout the agent has open.
 */
#[Scoped]
#[Bind(Projects\Support\WorkingProjectReader::class)]
interface WorkingProjectReader
{
    /**
     * The id of the project the agent works in: that of its terminal, of the folder its run has open, or of the folder
     * on the user's own machine it is connected to; none while it works in none of them.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function projectOf(string $actorId): Option;

    /**
     * The id of the checkout the agent works in now; none while it works in none.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function checkoutOf(string $actorId): Option;

    /**
     * Whether the agent works in the folder on a user's machine its project is linked to, and not in a copy of it.
     */
    public function isInLinkedFolder(string $actorId): bool;

    /**
     * The id of the project the run works or worked in; none when that is not certain.
     *
     * @param  DriverRunContract  $run
     * @return Option<string>
     */
    public function projectOfRun(DriverRunContract $run): Option;
}
