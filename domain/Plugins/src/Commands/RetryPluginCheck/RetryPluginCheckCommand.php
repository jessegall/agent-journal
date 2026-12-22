<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\RetryPluginCheck;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Resources\PluginCheckRunResource;

/**
 * An owner runs an ended check again on its project as a new run; the ended run keeps its outcome.
 *
 * @extends Command<PluginCheckRunResource>
 */
final readonly class RetryPluginCheckCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(PluginCheckRun::class)]
        public string $runId,
    ) {}
}
