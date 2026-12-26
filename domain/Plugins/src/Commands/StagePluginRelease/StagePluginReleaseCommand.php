<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StagePluginRelease;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Dto\PluginUpdate;
use Domain\Plugins\Resources\PluginReleaseResource;

/**
 * An owner stages a release of a plugin from a shipped package, an imported folder or a Git commit, to review and
 * approve; nothing is on yet.
 *
 * @extends Command<PluginReleaseResource>
 */
final readonly class StagePluginReleaseCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  StagePluginReleaseData  $data
     * @param  Option<PluginUpdate>  $update
     */
    public function __construct(public StagePluginReleaseData $data, public Option $update = new None()) {}
}
