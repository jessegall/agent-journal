<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AddChatRepository;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Data\AddChatRepositoryData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\ChatRepositoryResource;

/**
 * Puts a repository of GitHub, or every one of an owner, on the list of a chat for an account of the user.
 *
 * @extends IntegrationAccountCommand<ChatRepositoryResource>
 */
#[PageCommand]
#[Policy(IntegrationAccount::class, Authorize::Update)]
final readonly class AddChatRepositoryCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public AddChatRepositoryData $data,
    ) {}
}
