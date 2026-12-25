<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RestoreChatRepository;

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
 * Puts a repository that was taken off the list of a chat back as it was.
 *
 * @extends IntegrationAccountCommand<ChatRepositoryResource>
 */
#[PageCommand]
#[Policy(ChatRepository::class, Authorize::Update)]
final readonly class RestoreChatRepositoryCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ChatRepository::class)]
        public string $repositoryId,
    ) {}
}
