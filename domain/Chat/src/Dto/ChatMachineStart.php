<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Data\StartedConversationData;

/**
 * A new conversation and its selected place and run settings.
 */
final class ChatMachineStart extends JournalDto
{
    /**
     * @param  string  $machine
     * @param  string  $project
     * @param  StartedConversationData  $conversation
     * @param  AccountProvider  $provider
     * @param  string  $label
     * @param  Option<string>  $sourceInbox
     */
    public function __construct(
        public readonly string $machine,
        public readonly string $project,
        public readonly StartedConversationData $conversation,
        public readonly AccountProvider $provider,
        public readonly string $label,
        public readonly Option $sourceInbox = new None(),
    ) {}
}
