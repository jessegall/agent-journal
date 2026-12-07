<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\LeaveInbox;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Inboxes\InboxCommand;
use App\Inboxes\Policies\InboxPolicy;

/**
 * The caller leaves an inbox it is a member of.
 *
 * @extends InboxCommand<null>
 */
#[HandledBy(LeaveInboxHandler::class)]
#[Authorize(InboxPolicy::class, AccessType::Delete)]
final readonly class LeaveInboxCommand extends InboxCommand
{
    public function __construct(public string $inboxId) {}
}
