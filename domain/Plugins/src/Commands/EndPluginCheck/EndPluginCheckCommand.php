<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\EndPluginCheck;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;

/**
 * Ends a check run with what the checker reported; whether the claim still held it.
 *
 * @extends Command<bool>
 */
final readonly class EndPluginCheckCommand extends Command
{
    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(PluginCheckRun::class)]
        public string $runId,
        public string $claim,
        public CheckoutSnapshot $snapshot,
        public CheckReport $report,
    ) {}
}
