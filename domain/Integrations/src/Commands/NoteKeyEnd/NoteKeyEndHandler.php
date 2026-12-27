<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\NoteKeyEnd;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Jobs\NotifyUserOfKeyEnd;
use Domain\Integrations\Models\IntegrationAccount;
use Generator;

#[Handles(NoteKeyEndCommand::class)]
final readonly class NoteKeyEndHandler extends CommandHandler
{
    /**
     * Keeps for which end the user gets the notification, so a key that is renewed gets one of its own.
     *
     * @param  IntegrationAccount  $account
     * @return Generator<int, NotifyUserOfKeyEnd, mixed, IntegrationAccount>
     */
    public function handle(IntegrationAccount $account): Generator
    {
        if ($account->noteKeyEnd()) {
            yield new NotifyUserOfKeyEnd($account->id);
        }

        return $account;
    }
}
