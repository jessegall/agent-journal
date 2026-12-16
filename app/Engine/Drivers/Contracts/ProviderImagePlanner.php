<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Sessions\Dto\ImagePlan;

/**
 * Plans the image of a provider's agent program from its pinned files, and prepares its build folder when it is
 * built.
 */
interface ProviderImagePlanner
{
    /**
     * The plan of the provider's image for the machine Docker runs on, its recipe written and its key computed.
     */
    public function plan(AccountProvider $provider): ImagePlan;

    /**
     * Puts every file the plan's build needs into its build folder, each checked against its lock.
     */
    public function prepare(AccountProvider $provider, ImagePlan $plan): void;
}
