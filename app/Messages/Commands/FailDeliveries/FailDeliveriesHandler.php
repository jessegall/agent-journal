<?php

declare(strict_types=1);

namespace App\Messages\Commands\FailDeliveries;

use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Enums\StartRefusalType;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;

/**
 * Gives up on the messages a failed run of the agent was to deliver, with the reason its container was unavailable.
 */
final readonly class FailDeliveriesHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentResolver $agent,

    ) {}

    public function handle(FailDeliveriesCommand $command): void
    {
        $reason = StartRefusalType::ContainerUnavailable->explanation();
        $at = CarbonImmutable::now();

        $agent = $this->agent->resolve();

        foreach ($agent->messagesAwaitingDeliveryIn($command->turnId) as $message) {
            $message->failDelivery($reason, $at);
        }
    }
}
