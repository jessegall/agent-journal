<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\RefreshShippedProfiles;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Profiles\Commands\ProfileCommand;

/**
 * Has the shipped profiles written again, as what a domain ships changed.
 *
 * @extends ProfileCommand<null>
 */
#[InternalCommand]
final readonly class RefreshShippedProfilesCommand extends ProfileCommand {}
