<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AllowAllActionsInChat;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Commands\DescribedServiceCommand;
use Domain\Integrations\Models\DescribedService;

/**
 * Lets the agents of a chat do everything with the service, without asking its owner each time.
 *
 * @extends DescribedServiceCommand<null>
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class AllowAllActionsInChatCommand extends DescribedServiceCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(DescribedService::class)]
        public string $serviceId,
        public string $inboxId,
    ) {}
}
