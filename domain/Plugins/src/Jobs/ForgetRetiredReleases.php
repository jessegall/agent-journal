<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Support\PluginReleaseDisk;

/**
 * Deletes the kept files of a plugin's revoked releases that no project uses or can restore; every other release
 * keeps its exact bytes.
 */
final readonly class ForgetRetiredReleases implements Job
{
    /**
     * The most releases forgotten in one round.
     */
    private const int RELEASES_LIMIT = 50;

    public function __construct(public string $pluginId) {}

    /**
     * Deletes the files of each retired release of the plugin.
     */
    public function handle(PluginReleaseDisk $releases): void
    {
        $plugin = Plugin::query()->findOrFail($this->pluginId);

        $retired = $plugin->releases()->retired()
            ->limit(self::RELEASES_LIMIT)
            ->get();

        foreach ($retired as $release) {
            $releases->delete($release->digest);
        }
    }
}
