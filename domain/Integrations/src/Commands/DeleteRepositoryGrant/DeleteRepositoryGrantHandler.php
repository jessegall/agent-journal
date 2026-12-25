<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DeleteRepositoryGrant;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\RepositoryGrant;

#[Handles(DeleteRepositoryGrantCommand::class)]
final readonly class DeleteRepositoryGrantHandler extends CommandHandler
{
    /**
     * Takes it back.
     */
    public function handle(RepositoryGrant $grant): void
    {
        $account = $grant->account;

        $grant->delete();

        $account->noteChatChange();
    }
}
