<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\SetChatAccount;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\ChatAccountResource;

/**
 * Sets what the agents of a chat may do with an account of the user.
 *
 * @extends IntegrationAccountCommand<ChatAccountResource>
 */
#[PageCommand]
#[Policy(IntegrationAccount::class, Authorize::Update)]
final readonly class SetChatAccountCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public SetChatAccountData $data,
    ) {}
}
