<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\NarrowChats;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Data\NarrowChatsData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;

/**
 * Limits an account to the repository of its own project in each of the chats, where it opened every one.
 *
 * @extends IntegrationAccountCommand<IntegrationAccountResource>
 */
#[PageCommand]
#[Policy(IntegrationAccount::class, Authorize::Update)]
final readonly class NarrowChatsCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public NarrowChatsData $data,
    ) {}
}
