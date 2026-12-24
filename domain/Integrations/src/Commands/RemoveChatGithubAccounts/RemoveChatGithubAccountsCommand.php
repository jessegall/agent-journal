<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RemoveChatGithubAccounts;

use Domain\Integrations\Commands\IntegrationAccountCommand;

/**
 * Takes the GitHub accounts of a user that is gone out of every chat, so no agent works with their login any more.
 *
 * @extends IntegrationAccountCommand<null>
 */
final readonly class RemoveChatGithubAccountsCommand extends IntegrationAccountCommand
{
    public function __construct(public string $ownerActorId) {}
}
