<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\RecordInboxMemberSet;

use App\Bus\Attributes\HandledBy;
use App\Inboxes\InboxCommand;

/**
 * Records the exact set of members the inbox has now, so opening an inbox by those members finds this one; only a
 * join or a leave runs it.
 *
 * @extends InboxCommand<null>
 */
#[HandledBy(RecordInboxMemberSetHandler::class)]
final readonly class RecordInboxMemberSetCommand extends InboxCommand
{
    public function __construct(public string $inboxId) {}
}
