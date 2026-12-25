<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RemoveChatRepository;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Resources\ChatRepositoryResource;

/**
 * Takes a repository off the list of a chat.
 *
 * @extends IntegrationAccountCommand<ChatRepositoryResource>
 */
#[PageCommand]
#[Policy(ChatRepository::class, Authorize::Delete)]
final readonly class RemoveChatRepositoryCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ChatRepository::class)]
        public string $repositoryId,
    ) {}
}
