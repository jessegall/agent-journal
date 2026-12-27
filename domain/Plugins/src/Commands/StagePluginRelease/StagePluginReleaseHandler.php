<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StagePluginRelease;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\OwnerOnly;
use Domain\Plugins\Support\ReleaseStager;

/**
 * Stages a release for an owner of the journal.
 */
#[Handles(StagePluginReleaseCommand::class)]
final readonly class StagePluginReleaseHandler extends CommandHandler
{
    public function __construct(private ReleaseStager $stager) {}

    /**
     * Records the release of the source, or the newer one an update check found.
     */
    public function handle(StagePluginReleaseCommand $command, Actor $actor): PluginRelease
    {
        OwnerOnly::assert($actor);

        return $this->stager->stage($command->data, $actor, $command->update);
    }
}
