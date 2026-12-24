<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\PluginRelease;

/**
 * Runs the command of a tool in a container of its own, without network or keys, with the plugin's files under tools/ and
 * the fields the agent gave.
 */
final readonly class PluginToolContainer
{
    private const string TOOLS_FOLDER = 'tools/';

    /**
     * Where the container puts the fields the agent gave.
     */
    private const string INPUT_FILE = '/tmp/input.json';

    /**
     * The seconds an agent waits for a tool.
     */
    private const int SECONDS_LIMIT = 25;

    /**
     * The most bytes one environment variable takes once packed.
     */
    private const int PACKED_BYTES_LIMIT = 120_000;

    public function __construct(private ShortLivedContainerRunner $containers, private PluginReleaseDisk $disk) {}

    /**
     * How the command ended.
     *
     * @param  PluginRelease  $release
     * @param  PluginToolDescription  $tool
     * @param  array<string, mixed>  $input
     * @return ContainerResult
     */
    public function resultOf(PluginRelease $release, PluginToolDescription $tool, array $input): ContainerResult
    {
        $environment = new EnvironmentVariableBag()
            ->with('INPUT', self::packed((object) $input))
            ->with('FILES', self::packed((object) $this->filesOf($release)));

        $command = array_map(
            static fn (string $word): string => str_replace(PluginToolDescription::INPUT, self::INPUT_FILE, $word),
            $tool->command,
        );

        $start = ContainerStart::shortLived(CodeCommandmentsChecker::IMAGE, $environment, [])
            ->withCommand($command)
            ->isolatedWithin(ContainerLimit::of(cores: 1, memory: 1));

        return $this->containers->resultOfBuild(CodeCommandmentsChecker::DOCKERFILE, $start, self::SECONDS_LIMIT);
    }

    /**
     * The files of the release its tools may use, each as text that JSON takes, by their path.
     *
     * @param  PluginRelease  $release
     * @return array<string, string>
     */
    private function filesOf(PluginRelease $release): array
    {
        $folder = $this->disk->folderOf($release->digest);
        $files = [];

        foreach (PluginManifest::of($release->manifest)->files as $path) {
            if (str_starts_with($path, self::TOOLS_FOLDER)) {
                $files[$path] = base64_encode((string) file_get_contents("{$folder}/{$path}"));
            }
        }

        return $files;
    }

    /**
     * The values as one short text; refused when they are too large for the container.
     */
    private static function packed(object $values): string
    {
        $packed = base64_encode((string) gzencode(json_encode($values, JSON_THROW_ON_ERROR)));

        if (strlen($packed) > self::PACKED_BYTES_LIMIT) {
            throw PluginRefused::toolTooLarge();
        }

        return $packed;
    }
}
