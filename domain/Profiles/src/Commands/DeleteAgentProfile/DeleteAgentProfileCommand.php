<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\DeleteAgentProfile;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Profiles\Commands\ProfileCommand;

/**
 * Removes the assignment of a deleted actor to a profile.
 *
 * @extends ProfileCommand<null>
 */
#[InternalCommand]
final readonly class DeleteAgentProfileCommand extends ProfileCommand
{
    public function __construct(public string $actorId) {}
}
