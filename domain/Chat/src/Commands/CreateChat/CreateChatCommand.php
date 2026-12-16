<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChat;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Data\HiddenProfileData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use PhpOption\Option;

/**
 * Creates a chat: a new agent on the chosen account, model, effort and project, and an inbox between the actor and
 * that agent.
 */
#[Atomic]
final readonly class CreateChatCommand extends ChatCommand
{
    /**
     * @param  string  $accountId
     * @param  CreateChatData  $data
     * @param  Option<string>  $projectId  the project the agent works in; none for a chat without one
     * @param  Option<string>  $profileId  the profile the agent works by; none for an agent without one
     * @param  Option<RecordReference>  $subject  the record the chat is about, which its agent is told; none for any other chat
     * @param  Option<HiddenProfileData>  $hiddenProfile  the hidden profile the agent works by, made or refreshed first; none for a chat without one
     * @param  Option<CreateMessageData>  $message  the first message written in the chat; none for a chat that starts empty
     */
    public function __construct(
        #[Target(Account::class)]
        public string $accountId,
        public CreateChatData $data,
        public Option $projectId,
        public Option $profileId,
        public Option $subject,
        public Option $hiddenProfile,
        public Option $message,
    ) {}
}
