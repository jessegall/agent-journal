<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReadShownMessages;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Inboxes\Policies\InboxPolicy;
use Domain\Chat\ChatCommand;

/**
 * The viewer read the messages a page showed it: each is recorded as read, once, in one action.
 *
 * @extends ChatCommand<null>
 */
#[HandledBy(ReadShownMessagesHandler::class)]
#[Authorize(InboxPolicy::class, AccessType::ReadMessages)]
final readonly class ReadShownMessagesCommand extends ChatCommand
{
    /**
     * @param  list<string>  $messageIds
     */
    public function __construct(public string $inboxId, public array $messageIds) {}
}
