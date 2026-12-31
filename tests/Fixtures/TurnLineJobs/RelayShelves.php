<?php

declare(strict_types=1);

namespace Tests\Fixtures\TurnLineJobs;

use Domain\Core\Agents\Turns\MessageHandover;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * A job on the ordinary queue that carries a message.
 */
final class RelayShelves implements ShouldQueue
{
    public function handle(MessageHandover $handover): void {}
}
