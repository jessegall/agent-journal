<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\MoveInboxAddress;

use App\Inboxes\InboxCommand;

/**
 * Moves the inbox's address to the members it has now; only a join or a leave runs it.
 *
 * @extends InboxCommand<null>
 */
final readonly class MoveInboxAddressCommand extends InboxCommand
{
    public function __construct(public string $inboxId) {}
}
