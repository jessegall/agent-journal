<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\HoldAgentNotice;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Generator;

#[Handles(HoldAgentNoticeCommand::class)]
final readonly class HoldAgentNoticeHandler extends CommandHandler
{
    /**
     * Raises the held notice, which the agent's root state keeps until its next hook.
     *
     * @param  HoldAgentNoticeCommand  $command
     * @param  HoldAgentNoticeData  $data
     * @return Generator<mixed, AgentNoticeHeld>
     */
    public function handle(HoldAgentNoticeCommand $command, HoldAgentNoticeData $data): Generator
    {
        yield new AgentNoticeHeld(
            $command->actorId,
            $data->source,
            $data->text,
            inboxId: $data->inboxId,
            version: $data->version,
            writerId: $data->writerId,
        );
    }
}
