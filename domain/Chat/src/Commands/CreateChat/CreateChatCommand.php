<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChat;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\CreateChatData;
use PhpOption\Option;

/**
 * Creates a chat: a new agent on the chosen account, model, effort and project, and an inbox between the actor and
 * that agent.
 */
final readonly class CreateChatCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  Option<string>  $projectId  the project the agent works in; none for a chat without one
     * @param  Option<string>  $profileId  the profile the agent works by; none for an agent without one
     */
    public function __construct(
        #[Target(Account::class)]
        public string $accountId,
        public CreateChatData $data,
        public Option $projectId,
        public Option $profileId,
    ) {}
}
