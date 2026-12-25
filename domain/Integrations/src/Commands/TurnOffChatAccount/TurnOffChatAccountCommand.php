<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\TurnOffChatAccount;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Resources\ChatAccountResource;

/**
 * Turns an account off in a chat, also one of somebody else for the owner of the chat.
 *
 * @extends IntegrationAccountCommand<ChatAccountResource>
 */
#[PageCommand]
#[Policy(ChatAccount::class, Authorize::Update)]
final readonly class TurnOffChatAccountCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ChatAccount::class)]
        public string $chatAccountId,
    ) {}
}
