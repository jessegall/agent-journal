<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\WithdrawAgentNotice;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;

/**
 * Takes back work that is held for an agent and no longer waits for it; nothing when the agent was shown it already.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class WithdrawAgentNoticeCommand extends Command
{
    /**
     * @param  string  $actorId
     * @param  list<string>  $sources
     */
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public array $sources,
    ) {}
}
