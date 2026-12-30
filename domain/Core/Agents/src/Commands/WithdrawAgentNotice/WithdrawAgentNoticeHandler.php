<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\WithdrawAgentNotice;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Events\AgentNoticeWithdrawn;
use Generator;

#[Handles(WithdrawAgentNoticeCommand::class)]
final readonly class WithdrawAgentNoticeHandler extends CommandHandler
{
    /**
     * Raises that the notices were taken back, for the state that holds them.
     *
     * @param  WithdrawAgentNoticeCommand  $command
     * @return Generator<mixed, AgentNoticeWithdrawn>
     */
    public function handle(WithdrawAgentNoticeCommand $command): Generator
    {
        yield new AgentNoticeWithdrawn($command->actorId, $command->sources);
    }
}
