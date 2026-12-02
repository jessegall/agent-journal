<?php

declare(strict_types=1);

namespace App\Messages\Commands\FailDeliveries;

use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Models\Message;
use App\Sessions\Enums\StartRefusalType;
use Carbon\CarbonImmutable;

final readonly class FailDeliveriesHandler implements CommandHandler
{
    /**
     * The most waiting messages one failed run gives up on.
     */
    public const int MESSAGE_LIMIT = 100;

    public function handle(FailDeliveriesCommand $command): void
    {
        $agent = Agent::query()->findOrFail($command->agentId);
        $reason = StartRefusalType::ContainerUnavailable->explanation();
        $at = CarbonImmutable::now();

        Message::query()->unreadBy($agent)->awaitingDelivery()->limit(self::MESSAGE_LIMIT)->get()
            ->each(fn (Message $message) => $message->failDelivery($reason, $at));
    }
}
