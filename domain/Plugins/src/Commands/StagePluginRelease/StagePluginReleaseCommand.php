<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StagePluginRelease;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Plugins\Resources\PluginReleaseResource;

/**
 * An owner stages a package the journal ships as a release of its plugin, to review and approve; nothing is on yet.
 *
 * @extends Command<PluginReleaseResource>
 */
final readonly class StagePluginReleaseCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public string $packageKey) {}
}
