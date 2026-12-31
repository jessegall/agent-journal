<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ResumeWaitingDelivery;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Commands\ResumeTurnDelivery\ResumeTurnDeliveryCommand;
use Domain\Core\Agents\Data\DeliveryVersionData;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Policies\TurnDeliveryPolicy;
use Generator;

#[Handles(ResumeWaitingDeliveryCommand::class)]
final readonly class ResumeWaitingDeliveryHandler extends CommandHandler
{
    public function __construct(private TurnDeliveryPolicy $policy) {}

    /**
     * Resumes the newest waiting delivery of the agent in the chat, for who may write there.
     *
     * @param  ResumeWaitingDeliveryCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, ResumeTurnDeliveryCommand, mixed, bool>
     */
    public function handle(ResumeWaitingDeliveryCommand $command, Actor $actor): Generator
    {
        if (! $this->policy->resumeIn($actor, $command->inboxId)) {
            throw AgentRefused::cannotTryAgain();
        }

        $waiting = TurnDelivery::query()
            ->inInbox($command->inboxId)
            ->newestWaitingForActors([$command->agentActorId])
            ->option();

        foreach ($waiting as $delivery) {
            $data = DeliveryVersionData::new($delivery->version);

            yield new ResumeTurnDeliveryCommand($delivery->id, $data);

            return true;
        }

        return false;
    }
}
