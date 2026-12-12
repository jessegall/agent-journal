<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChat;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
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
    /**
     * @param  Option<string>  $projectId  the project the agent works in; none for a chat without one
     */
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        #[Target(Account::class)]
        public string $accountId,
        public CreateChatData $data,
        public Option $projectId,
    ) {}
}
