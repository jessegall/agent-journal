<?php

declare(strict_types=1);

namespace Tests\Fixtures\YieldedCommandOverlap;

use App\Bus\Command;

/**
 * The command of the fixture handler that retires an agent and removes it from an inbox.
 *
 * @extends Command<null>
 */
final readonly class RetireAndRemoveCommand extends Command
{
    public function __construct(public string $agentId, public string $inboxId) {}
}
