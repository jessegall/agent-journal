<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockRestart;

use App\Bus\Attributes\ReadsOneSnapshot;
use Domain\Chat\ChatCommand;

/**
 * A restart asked of an agent docks in that agent's own chat with a chat mark that reads its card. The chat's
 * membership and the docked record's visibility and ownership are read without locks.
 *
 * @extends ChatCommand<null>
 */
#[ReadsOneSnapshot]
final readonly class DockRestartCommand extends ChatCommand
{
    public function __construct(public string $restartId) {}
}
