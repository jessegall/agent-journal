<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\RemoveShippedProfile;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Profiles\Commands\ProfileCommand;

/**
 * Takes away a profile an earlier version of the journal shipped and this one no longer does.
 *
 * @extends ProfileCommand<null>
 */
#[InternalCommand]
final readonly class RemoveShippedProfileCommand extends ProfileCommand
{
    public function __construct(
        public string $profileId,
    ) {}
}
