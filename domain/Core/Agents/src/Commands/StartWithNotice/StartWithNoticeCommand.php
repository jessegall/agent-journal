<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StartWithNotice;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Core\Agents\Data\HoldAgentNoticeData;

/**
 * Holds work for an agent until its next hook, and starts a turn of it when it runs none.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class StartWithNoticeCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public HoldAgentNoticeData $data,
    ) {}
}
