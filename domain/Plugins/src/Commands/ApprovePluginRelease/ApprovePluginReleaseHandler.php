<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\ApprovePluginRelease;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\OwnerOnly;

/**
 * Approves the release when an owner asks and its digest is the one they reviewed.
 */
#[Handles(ApprovePluginReleaseCommand::class)]
final readonly class ApprovePluginReleaseHandler extends CommandHandler
{
    public function handle(
        ApprovePluginReleaseCommand $command,
        Plugin $plugin,
        PluginRelease $release,
        Actor $actor,
    ): PluginRelease {
        OwnerOnly::assert($actor);

        $release->approve($command->reviewedDigest);

        return $release;
    }
}
