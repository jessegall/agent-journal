<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\RemoveShippedProfile;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Profiles\Commands\ProfileCommand;

/**
 * Takes away a profile an earlier version of the journal shipped and this one no longer does.
 *
 * @extends ProfileCommand<void>
 */
#[InternalCommand]
final readonly class RemoveShippedProfileCommand extends ProfileCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public string $profileId,
    ) {}
}
