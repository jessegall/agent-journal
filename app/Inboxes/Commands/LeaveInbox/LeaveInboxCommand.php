<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\LeaveInbox;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Inboxes\InboxCommand;
use App\Inboxes\InboxTarget;
use App\Inboxes\Policies\InboxPolicy;
use App\Inboxes\ReadsInboxTarget;

/**
 * The caller leaves an inbox it is a member of.
 *
 * @extends InboxCommand<null>
 */
#[Authorize(InboxPolicy::class, AccessType::Delete)]
final readonly class LeaveInboxCommand extends InboxCommand implements InboxTarget
{
    use ReadsInboxTarget;

    public function __construct(public string $inboxId) {}
}
