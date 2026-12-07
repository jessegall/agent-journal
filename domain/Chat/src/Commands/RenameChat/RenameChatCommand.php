<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RenameChat;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Inboxes\InboxTarget;
use App\Inboxes\Policies\InboxPolicy;
use App\Inboxes\ReadsInboxTarget;
use Domain\Chat\ChatCommand;

/**
 * Renames a chat the caller is in.
 *
 * @extends ChatCommand<null>
 */
#[Authorize(InboxPolicy::class, AccessType::Edit)]
final readonly class RenameChatCommand extends ChatCommand implements InboxTarget
{
    use ReadsInboxTarget;

    public function __construct(public string $inboxId, public string $name) {}
}
