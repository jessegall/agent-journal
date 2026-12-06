<?php

declare(strict_types=1);

namespace App\Messages\Commands\FailDeliveries;

use App\Bus\Contracts\CommandHandler;
use App\Messages\Models\Message;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Sessions\Enums\StartRefusalType;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;

final readonly class FailDeliveriesHandler implements CommandHandler
{
    /**
     * The most waiting messages one failed run gives up on.
     */
    public const int MESSAGE_LIMIT = 100;

    public function __construct(
        #[Resolver]
        private MessageResolver $messageResolver,
        #[Resolver]
        private AgentResolver $agentResolver,
    ) {}

    public function handle(FailDeliveriesCommand $command): void
    {
        $agent = $this->agentResolver->oneById($command->agentId)->resolve();
        $reason = StartRefusalType::ContainerUnavailable->explanation();
        $at = CarbonImmutable::now();

        $messages = $this->messageResolver->awaitingDeliveryInTurn($agent, $command->turnId, self::MESSAGE_LIMIT)->resolve();
        $messages->each(fn (Message $message) => $message->failDelivery($reason, $at));
    }
}
