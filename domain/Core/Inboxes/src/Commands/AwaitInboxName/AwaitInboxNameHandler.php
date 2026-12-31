<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\AwaitInboxName;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(AwaitInboxNameCommand::class)]
final readonly class AwaitInboxNameHandler extends CommandHandler
{
    /**
     * Records that the name is being made.
     */
    public function handle(AwaitInboxNameCommand $command, Inbox $inbox): Inbox
    {
        $inbox->awaitName($command->until);

        return $inbox;
    }
}
