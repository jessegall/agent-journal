<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\KeepCheckedRepository;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Keeps that GitHub is requested for a refused repository with an account, and gives back whether that is the first time in
 * the chat that day.
 *
 * @extends IntegrationAccountCommand<bool>
 */
#[InternalCommand]
final readonly class KeepCheckedRepositoryCommand extends IntegrationAccountCommand
{
    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public string $inboxId,
        public RepositoryAddress $repository,
    ) {}
}
