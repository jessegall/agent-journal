<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\GiveFindings;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Data\GiveFindingsData;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Resources\PluginCheckRunResource;

/**
 * An owner gives findings of a check to an agent, as one task or as one for each file.
 *
 * @extends Command<PluginCheckRunResource>
 */
#[Atomic]
final readonly class GiveFindingsCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        #[Child(PluginCheckRun::class)]
        public string $runId,
        public GiveFindingsData $data,
    ) {}
}
