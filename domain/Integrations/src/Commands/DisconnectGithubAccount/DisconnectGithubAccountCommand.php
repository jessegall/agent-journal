<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DisconnectGithubAccount;

use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\IntegrationCommand;

/**
 * Disconnects the owner's GitHub account: the journal reads nothing more with it and erases its sealed credential. The
 * token itself stays valid at GitHub until the owner revokes it there.
 *
 * @extends IntegrationCommand<null>
 *
 * @deprecated
 */
final readonly class DisconnectGithubAccountCommand extends IntegrationCommand
{
    /**
     * The provider whose account the command works with, read by the account's scope.
     */
    public function provider(): IntegrationProvider
    {
        return IntegrationProvider::Github;
    }
}
