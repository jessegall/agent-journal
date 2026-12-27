<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\FailPluginCheck;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;

/**
 * Ends a check run that a worker holds as failed; whether the claim still held it.
 *
 * @extends Command<bool>
 */
final readonly class FailPluginCheckCommand extends Command
{
    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(PluginCheckRun::class)]
        public string $runId,
        public string $claim,
        public string $reason,
    ) {}
}
