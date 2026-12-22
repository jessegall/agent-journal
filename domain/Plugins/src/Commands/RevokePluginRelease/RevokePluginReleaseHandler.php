<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\RevokePluginRelease;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\OwnerOnly;

/**
 * Revokes the release when an owner asks.
 */
#[Handles(RevokePluginReleaseCommand::class)]
final readonly class RevokePluginReleaseHandler extends CommandHandler
{
    public function handle(
        RevokePluginReleaseCommand $command,
        Plugin $plugin,
        PluginRelease $release,
        Actor $actor,
    ): bool {
        OwnerOnly::assert($actor);

        $plugin->revoke($release);

        return true;
    }
}
