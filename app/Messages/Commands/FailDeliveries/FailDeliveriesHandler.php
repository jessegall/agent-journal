<?php

declare(strict_types=1);

namespace App\Messages\Commands\FailDeliveries;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Enums\StartRefusalType;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;

/**
 * Gives up on the messages a failed run of the agent was to deliver, with the reason its container was unavailable.
 */
final readonly class FailDeliveriesHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('agent')]
        private AgentSessionResolver $session,

    ) {}

    public function handle(FailDeliveriesCommand $command): void
    {
        $reason = StartRefusalType::ContainerUnavailable->explanation();
        $at = CarbonImmutable::now();

        $session = $this->session->resolve();

        foreach ($session->agent->messagesAwaitingDeliveryIn($command->turnId) as $message) {
            $message->failDelivery($reason, $at);
        }
    }
}
