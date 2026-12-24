<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\ApprovePluginRelease;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\OwnerOnly;

#[Handles(ApprovePluginReleaseCommand::class)]
final readonly class ApprovePluginReleaseHandler extends CommandHandler
{
    /**
     * Approves the release for an owner of the journal; refused when its digest is not the one they reviewed.
     */
    public function handle(ApprovePluginReleaseCommand $command, PluginRelease $release, Actor $actor): PluginRelease
    {
        OwnerOnly::assert($actor);

        $release->approve($command->reviewedDigest);

        return $release;
    }
}
