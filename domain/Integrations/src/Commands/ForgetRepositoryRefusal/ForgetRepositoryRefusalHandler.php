<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ForgetRepositoryRefusal;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryRefusal;

#[Handles(ForgetRepositoryRefusalCommand::class)]
final readonly class ForgetRepositoryRefusalHandler extends CommandHandler
{
    /**
     * Forgets it.
     */
    public function handle(ForgetRepositoryRefusalCommand $command, IntegrationAccount $account): void
    {
        RepositoryRefusal::forget($account, $command->inboxId, $command->repository);
    }
}
