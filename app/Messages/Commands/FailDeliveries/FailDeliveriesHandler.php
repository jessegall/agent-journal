<?php

declare(strict_types=1);

namespace App\Messages\Commands\FailDeliveries;

use App\Bus\Contracts\CommandHandler;
use App\Messages\Models\Message;
use App\Resolvers\Messages\MessageResolver;
use App\Sessions\Enums\StartRefusalType;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

// ----------[ Scopes ]----------

#[Scoped(Message::class, new PredicateScope('awaitingDeliveryInTurn', new Bind('agentId'), new Bind('turnId')))]

/**
 * Gives up on the messages a failed run of the agent was to deliver, with the reason its container was unavailable.
 */
final readonly class FailDeliveriesHandler implements CommandHandler
{
    /**
     * @param  MessageResolver<Collection<int, Message>>  $messages
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION), Lock]
        private MessageResolver $messages,

    ) {}

    public function handle(FailDeliveriesCommand $command): void
    {
        $reason = StartRefusalType::ContainerUnavailable->explanation();
        $at = CarbonImmutable::now();

        foreach ($this->messages->resolve() as $message) {
            $message->failDelivery($reason, $at);
        }
    }
}
