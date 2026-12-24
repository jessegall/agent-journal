<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StopAllowingAllActionsInChat;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Commands\DescribedServiceCommand;
use Domain\Integrations\Models\DescribedService;

/**
 * Makes the agents of a chat request the approval of the service's owner again before anything that does more than
 * read.
 *
 * @extends DescribedServiceCommand<null>
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class StopAllowingAllActionsInChatCommand extends DescribedServiceCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(DescribedService::class)]
        public string $serviceId,
        public string $inboxId,
    ) {}
}
