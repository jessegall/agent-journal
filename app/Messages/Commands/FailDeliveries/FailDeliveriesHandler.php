<?php

declare(strict_types=1);

namespace App\Messages\Commands\FailDeliveries;

use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Models\Message;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Sessions\Enums\StartRefusalType;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Carbon\CarbonImmutable;

// ----------[ Resolver Scopes ]----------

#[Scoped(Agent::class, [
    new IdScope(new EntryValue('command.agentId')),
])]

// ----------[ Class ]----------

final readonly class FailDeliveriesHandler implements CommandHandler
{
    /**
     * The most waiting messages one failed run gives up on.
     */
    public const int MESSAGE_LIMIT = 100;

    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        #[Resolver]
        private MessageResolver $messageResolver,

    ) {}

    public function handle(FailDeliveriesCommand $command): void
    {
        $agent = $this->agent->resolve();
        $reason = StartRefusalType::ContainerUnavailable->explanation();
        $at = CarbonImmutable::now();

        $messages = $this->messageResolver->awaitingDeliveryInTurn($agent, $command->turnId, self::MESSAGE_LIMIT)->resolve();
        $messages->each(fn (Message $message) => $message->failDelivery($reason, $at));
    }
}
