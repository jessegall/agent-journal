<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DisconnectGithubAccount;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\IntegrationCommand;
use Domain\Integrations\Policies\IntegrationPolicy;

/**
 * Disconnects the owner's GitHub account: the journal reads nothing more with it and erases its sealed credential. The
 * token itself stays valid at GitHub until the owner revokes it there.
 *
 * @extends IntegrationCommand<null>
 */
#[HandledBy(DisconnectGithubAccountHandler::class)]
#[Authorize(IntegrationPolicy::class, AccessType::Delete)]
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
