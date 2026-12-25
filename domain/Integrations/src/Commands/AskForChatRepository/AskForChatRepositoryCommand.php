<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AskForChatRepository;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Models\ChatRepository;

/**
 * Asks somebody else to let the agents of a chat reach a repository on its list with their account.
 *
 * @extends IntegrationAccountCommand<null>
 */
#[PageCommand]
#[Policy(ChatRepository::class, Authorize::Use)]
final readonly class AskForChatRepositoryCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ChatRepository::class)]
        public string $repositoryId,
    ) {}
}
