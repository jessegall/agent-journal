<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Dto;

use App\Engine\Data\Attributes\AsGiven;
use App\Engine\Data\JournalDto;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * Where the talk of an agent stands for one viewer: the inboxes it shares with its parent, or else the chats it came from.
 */
final class AgentTalkSources extends JournalDto
{
    /**
     * @param  AgentContract  $agent
     * @param  list<InboxContract>  $parentInboxes
     * @param  list<InboxContract>  $chats  those the viewer may see; none while there are inboxes with the parent
     */
    public function __construct(
        #[AsGiven]
        public readonly AgentContract $agent,
        #[AsGiven]
        public readonly array $parentInboxes,
        #[AsGiven]
        public readonly array $chats,
    ) {}
}
