<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\KeepRepositoryRefusal;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryRefusal;

#[Handles(KeepRepositoryRefusalCommand::class)]
final readonly class KeepRepositoryRefusalHandler extends CommandHandler
{
    /**
     * Keeps it, unless it is kept already.
     */
    public function handle(KeepRepositoryRefusalCommand $command, IntegrationAccount $account): bool
    {
        return RepositoryRefusal::keep($account, $command->inboxId, $command->repository);
    }
}
