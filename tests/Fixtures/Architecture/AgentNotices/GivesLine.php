<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\AgentNotices;

use App\Engine\Bus\CommandBus;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Events\AgentNoticeHeld;

/**
 * A listener that tells an agent something by itself, which the rule must find.
 */
final readonly class GivesLine
{
    public function __construct(private CommandBus $commands) {}

    public function handle(string $actorId, HoldAgentNoticeData $data): AgentNoticeHeld
    {
        $this->commands->dispatch(new HoldAgentNoticeCommand($actorId, $data));
        $this->commands->dispatch(new StartWithNoticeCommand($actorId, $data));

        return new AgentNoticeHeld($actorId, $data->source, $data->text);
    }
}
