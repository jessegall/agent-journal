<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\KeepCheckedRepository;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\CheckedRepository;
use Domain\Integrations\Models\IntegrationAccount;

#[Handles(KeepCheckedRepositoryCommand::class)]
final readonly class KeepCheckedRepositoryHandler extends CommandHandler
{
    /**
     * Keeps it, unless it is kept already.
     */
    public function handle(KeepCheckedRepositoryCommand $command, IntegrationAccount $account): bool
    {
        return CheckedRepository::keep($account, $command->inboxId, $command->repository);
    }
}
