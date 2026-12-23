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
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Support\OwnerInboxReader;
use Generator;

#[Handles(StartWithNoticeCommand::class)]
final readonly class StartWithNoticeHandler extends CommandHandler
{
    public function __construct(private AgentRunnerResolver $runners, private OwnerInboxReader $ownerInboxes) {}

    /**
     * Raises the held notice, and then starts a turn in the inbox where work waits for the agent; an agent that runs in
     * a place of its own is started there.
     *
     * @param  StartWithNoticeCommand  $command
     * @param  Actor  $actor
     * @param  HoldAgentNoticeData  $data
     * @return Generator<int, BusMessage>
     */
    public function handle(StartWithNoticeCommand $command, Actor $actor, HoldAgentNoticeData $data): Generator
    {
        yield new AgentNoticeHeld($command->actorId, $data->source, $data->text, $data->inboxId, $data->version);

        if ($this->runners->claimingRunnerOf($command->actorId)->isDefined()) {
            return;
        }

        foreach ($this->ownerInboxes->inboxAwaiting($actor) as $inboxId) {
            yield new StartWithNotice($command->actorId, $inboxId, $data->source);
        }
    }
}
