<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\KeepProjectGithubAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;

#[Handles(KeepProjectGithubAccountCommand::class)]
final readonly class KeepProjectGithubAccountHandler extends CommandHandler
{
    /**
     * The project's account from now on.
     */
    public function handle(KeepProjectGithubAccountCommand $command, IntegrationAccount $account): ProjectGithubAccount
    {
        return ProjectGithubAccount::create($account, $command->projectId, $command->repository);
    }
}
