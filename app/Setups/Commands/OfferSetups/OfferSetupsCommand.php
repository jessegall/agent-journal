<?php

declare(strict_types=1);

namespace App\Setups\Commands\OfferSetups;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Setups\Policies\SetupsPolicy;
use App\Setups\SetupCommand;

/**
 * The owner is offered every setup they have no run of yet, each at its first step; a setup they have keeps its run.
 *
 * @extends SetupCommand<null>
 */
#[Authorize(SetupsPolicy::class, AccessType::Create)]
final readonly class OfferSetupsCommand extends SetupCommand {}
