<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\FinishPluginUpdateCheck;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\PluginUpdateStatus;
use Domain\Plugins\Models\Plugin;

/**
 * Records the result of a plugin update check.
 *
 * @extends Command<null>
 */
final readonly class FinishPluginUpdateCheckCommand extends Command
{
    /**
     * @param  string  $key
     * @param  PluginUpdateStatus  $status
     * @param  Option<string>  $pluginId
     */
    public function __construct(
        public string $key,
        public PluginUpdateStatus $status,
        #[Target(Plugin::class)]
        public Option $pluginId = new None(),
    ) {}
}
