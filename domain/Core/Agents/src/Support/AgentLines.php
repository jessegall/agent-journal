<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\Contracts\AgentLineKeeper;
use App\Engine\States\HeldLine;
use App\Engine\States\WakeLine;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Override;

/**
 * Keeps the lines of states as notices of their agents.
 */
final readonly class AgentLines implements AgentLineKeeper
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commandToHold(string $actorId, HeldLine $line): BusMessage
    {
        $data = HoldAgentNoticeData::new(
            $line->source,
            $line->text,
            $line->inboxId,
            $line->version,
            $line->writerId,
        );

        return new HoldAgentNoticeCommand($actorId, $data);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commandToWake(string $actorId, WakeLine $line): BusMessage
    {
        $data = HoldAgentNoticeData::new(
            $line->source,
            $line->text,
            $line->inboxId,
            $line->version,
            $line->writerId,
        );

        return new StartWithNoticeCommand($actorId, $data);
    }
}
