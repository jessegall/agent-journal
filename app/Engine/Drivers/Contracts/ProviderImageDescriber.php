<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Sessions\Dto\ImageDefinition;

/**
 * Describes the image of a provider's agent driver from its pinned files, and prepares its build folder when it is
 * built.
 */
interface ProviderImageDescriber
{
    /**
     * The definition of the provider's image for the machine Docker runs on, its recipe written and its key computed.
     */
    public function definition(AccountProvider $provider): ImageDefinition;

    /**
     * The version of the driver the provider's image has.
     */
    public function versionOf(AccountProvider $provider): string;

    /**
     * Puts every file the definition's build needs into its build folder, each checked against its lock.
     */
    public function prepare(AccountProvider $provider, ImageDefinition $definition): void;
}
