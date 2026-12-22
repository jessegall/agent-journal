<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\ScheduleAdvisoryCheck;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Data\ScheduleAdvisoryCheckData;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Resources\PluginCheckRunResource;

/**
 * An agent's edits schedule one check of a plugin on the checkout they were made in, replacing the run of that check
 * the agent's earlier edits started; the run only advises.
 *
 * @extends Command<PluginCheckRunResource>
 */
#[InternalCommand]
final readonly class ScheduleAdvisoryCheckCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Plugin::class)]
        public string $pluginId,
        public ScheduleAdvisoryCheckData $data,
    ) {}
}
