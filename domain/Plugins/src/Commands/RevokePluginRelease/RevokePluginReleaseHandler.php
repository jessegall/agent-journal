<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\RevokePluginRelease;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Plugins\Jobs\EndEachFinishedReview;
use Domain\Plugins\Jobs\ForgetRetiredReleases;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\OwnerOnly;
use Generator;

/**
 * Revokes the release when an owner asks, ends the reviews that went on
 * under it, and lets its files go once nothing needs them.
 */
#[Handles(RevokePluginReleaseCommand::class)]
final readonly class RevokePluginReleaseHandler extends CommandHandler
{
    /**
     * @param  RevokePluginReleaseCommand  $command
     * @param  Plugin  $plugin
     * @param  PluginRelease  $release
     * @param  Actor  $actor
     * @return Generator<int, ForgetRetiredReleases|EndEachFinishedReview, mixed, bool>
     */
    public function handle(
        RevokePluginReleaseCommand $command,
        Plugin $plugin,
        PluginRelease $release,
        Actor $actor,
    ): Generator {
        OwnerOnly::assert($actor);

        $plugin->revoke($release);

        yield new ForgetRetiredReleases($command->pluginId);
        yield new EndEachFinishedReview(new Some($command->pluginId), new None(), new Some($release->id));

        return true;
    }
}
