<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChat;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\CreateChatData;
use PhpOption\Option;

/**
 * Creates a chat: a new agent on the chosen account, model, effort and project, and an inbox between the actor and
 * that agent.
 */
#[Atomic]
final readonly class CreateChatCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $accountId
     * @param  CreateChatData  $data
     * @param  Option<string>  $projectId  the project the agent works in; none for a chat without one
     * @param  Option<string>  $profileId  the profile the agent works by; none for an agent without one
     * @param  Option<RecordReference>  $subject  the record the chat is about, which its agent is told; none for any other chat
     */
    public function __construct(
        #[Target(Account::class)]
        public string $accountId,
        public CreateChatData $data,
        public Option $projectId,
        public Option $profileId,
        public Option $subject,
    ) {}
}
