<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\HoldAgentNotice;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Core\Agents\Data\HoldAgentNoticeData;

/**
 * Keeps work that waits for an agent running in a place of its own, which its program is sent at its next hook.
 *
 * @extends Command<null>
 */
final readonly class HoldAgentNoticeCommand extends Command
{
    public function __construct(
        #[Target(Actor::class)]
        public string $actorId,
        public HoldAgentNoticeData $data,
    ) {}
}
