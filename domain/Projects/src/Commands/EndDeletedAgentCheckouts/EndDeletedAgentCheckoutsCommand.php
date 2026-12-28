<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\EndDeletedAgentCheckouts;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Projects\Commands\ProjectCommand;

/**
 * Ends what an agent held of the folders of others once it is deleted. A copy of its own goes with the work in it.
 *
 * @extends ProjectCommand<null>
 */
#[InternalCommand]
final readonly class EndDeletedAgentCheckoutsCommand extends ProjectCommand
{
    public function __construct(public string $actorId) {}
}
