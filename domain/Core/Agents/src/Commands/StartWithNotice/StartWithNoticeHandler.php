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
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Support\OwnerInboxReader;
use Domain\Core\Agents\Turns\ExpectedStartReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Generator;

#[Handles(StartWithNoticeCommand::class)]
final readonly class StartWithNoticeHandler extends CommandHandler
{
    public function __construct(
        private OwnerInboxReader $ownerInboxes,
        private ExpectedStartReader $starts,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Raises the held notice, and then starts the agent for it in the inbox where work waits for it, which its chat
     * shows at once.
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
            foreach ($this->starts->newsStartOf($command->actorId, $inboxId) as $start) {
                AgentStart::record($actor, $this->inboxes->findById($inboxId)->get(), $start);
            }

            yield new StartWithNotice($command->actorId, $inboxId, $data->source);
        }
    }
}
