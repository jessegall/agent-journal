<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ForgetCheckedRepository;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\CheckedRepository;
use Domain\Integrations\Models\IntegrationAccount;

#[Handles(ForgetCheckedRepositoryCommand::class)]
final readonly class ForgetCheckedRepositoryHandler extends CommandHandler
{
    /**
     * Forgets it.
     */
    public function handle(ForgetCheckedRepositoryCommand $command, IntegrationAccount $account): void
    {
        CheckedRepository::forget($account, $command->inboxId, $command->repository);
    }
}
