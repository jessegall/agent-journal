<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StopUsingChatGithubAccount;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Takes this GitHub account from the agents of a chat, when they work with it.
 *
 * @extends IntegrationAccountCommand<null>
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[Policy(IntegrationAccount::class, Authorize::Update)]
final readonly class StopUsingChatGithubAccountCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public string $inboxId,
    ) {}
}
