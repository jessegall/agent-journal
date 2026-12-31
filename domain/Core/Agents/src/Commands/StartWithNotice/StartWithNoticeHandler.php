<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StartWithNotice;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Support\OwnerInboxReader;
use Generator;

#[Handles(StartWithNoticeCommand::class)]
final readonly class StartWithNoticeHandler extends CommandHandler
{
    public function __construct(private OwnerInboxReader $ownerInboxes) {}

    /**
     * Raises the held notice, and then starts the agent for it in the inbox where work waits for it.
     *
     * @param  StartWithNoticeCommand  $command
     * @param  Actor  $actor
     * @param  HoldAgentNoticeData  $data
     * @return Generator<int, BusMessage>
     */
    public function handle(StartWithNoticeCommand $command, Actor $actor, HoldAgentNoticeData $data): Generator
    {
        yield new AgentNoticeHeld(
            $command->actorId,
            $data->source,
            $data->text,
            startsAgent: true,
            inboxId: $data->inboxId,
            version: $data->version,
            writerId: $data->writerId,
        );

        foreach ($this->ownerInboxes->inboxAwaiting($actor) as $inboxId) {
            yield new StartWithNotice($command->actorId, $inboxId, $data->source);
        }
    }
}
