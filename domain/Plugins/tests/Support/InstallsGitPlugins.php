<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\StagePluginRelease\StagePluginReleaseCommand;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Models\Plugin;
use Tests\Drivers\SeenDocker;

/**
 * Plugins that came from a Git repository, which a container that never runs answers for.
 */
trait InstallsGitPlugins
{
    private const string REPOSITORY = 'https://git.example/plugin.git';

    private const string COMMIT = '0123456789abcdef0123456789abcdef01234567';

    private SeenDocker $git;

    private string $fetchedRevision;

    /**
     * An approved Git release at the test repository.
     */
    private function installedGitPlugin(string $version): Plugin
    {
        $this->gitPrints([], $this->packageOutput($version));

        $source = StagePluginReleaseData::new(PluginSourceType::Git, self::REPOSITORY, commit: self::COMMIT);
        $release = $this->dispatch(new StagePluginReleaseCommand($source));

        $this->dispatch(new ApprovePluginReleaseCommand($release->pluginId, $release->id, $release->digest));

        $this->assertGitRequests();

        return Plugin::query()->findOrFail($release->pluginId);
    }

    /**
     * The launcher output for a plugin with no files beyond its manifest.
     */
    private function packageOutput(string $version, string $key = 'test-plugin'): string
    {
        $manifest = json_encode([
            'key' => $key,
            'version' => $version,
            'manifestVersion' => 1,
            'protocolVersion' => 1,
        ], JSON_THROW_ON_ERROR);

        $encoded = base64_encode($manifest);

        return 'commit'."\t".self::COMMIT."\nfile\tmanifest.json\t{$encoded}\nresult\tstaged\n";
    }

    /**
     * The tag lookup and stage outputs, asserting the recorded address and pinned revision sent to Git.
     *
     * @param  list<string>  $tags
     * @param  string  $output
     * @param  string  $revision
     */
    private function gitPrints(array $tags, string $output, string $revision = ''): void
    {
        $this->git = new SeenDocker();

        $this->git->containerOutputs = $tags === [] ? [$output] : [implode("\n", $tags)."\n", $output];

        $this->fetchedRevision = $revision;

        $this->app->instance(DockerService::class, $this->git);
    }

    /**
     * The Git containers use the installed source and fetch the selected revision without mounting files.
     */
    private function assertGitRequests(): void
    {
        foreach ($this->git->startedContainers as $start) {
            $environment = $start->environment;

            $this->assertSame([], $start->mounts);
            $this->assertSame(self::REPOSITORY, $environment->valueOf('REPOSITORY')->get());

            if (! $environment->has('LIST_TAGS')) {
                $this->assertSame($this->fetchedRevision, $environment->valueOf('REVISION')->get());
                $this->assertSame(self::COMMIT, $environment->valueOf('COMMIT')->get());
            }
        }
    }
}
