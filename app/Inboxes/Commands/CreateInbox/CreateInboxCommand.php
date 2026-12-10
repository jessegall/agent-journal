<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\CreateInbox;

use App\Bus\Attributes\HandledBy;
use App\Inboxes\InboxCommand;
use App\Support\Data\RecordIdentity;

/**
 * Makes an empty inbox under its label. Only opening an inbox for its members and installing the journal's named
 * inboxes run it. Answers the inbox.
 *
 * @extends InboxCommand<RecordIdentity>
 */
#[HandledBy(CreateInboxHandler::class)]
final readonly class CreateInboxCommand extends InboxCommand
{
    public function __construct(public string $label) {}
}
