<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\FailQueuedPluginCheck;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;

/**
 * Ends a check run that never started as failed; whether it was still in the queue.
 *
 * @extends Command<bool>
 */
final readonly class FailQueuedPluginCheckCommand extends Command
{
    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(PluginCheckRun::class)]
        public string $runId,
        public string $reason,
    ) {}
}
