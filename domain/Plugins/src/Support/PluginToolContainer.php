<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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
     * Where the container puts the files of the project the agent named.
     */
    private const string NAMED_FOLDER = '/tmp/named';

    /**
     * Where the container sees the copy of the project.
     */
    private const string PROJECT_FOLDER = '/project';

    /**
     * The seconds an agent waits for a tool.
     */
    private const int SECONDS_LIMIT = 25;

    /**
     * The most bytes one environment variable takes once packed, and over how many of them the input may go.
     */
    private const int PACKED_BYTES_LIMIT = 120_000;

    private const int INPUT_PIECES_LIMIT = 8;

    /**
     * The megabytes of what a command prints that Docker keeps: a dashboard of its largest size, written as a log.
     */
    private const int LOG_MEGABYTES = 4;

    public function __construct(private ShortLivedContainerRunner $containers, private PluginReleaseDisk $disk) {}

    /**
     * How the command ended. Of the snapshots it sees only the folder it is given, never the copy of another project.
     *
     * @param  PluginRelease  $release
     * @param  non-empty-list<string>  $command
     * @param  array<string, mixed>  $input
     * @param  Option<string>  $snapshotFolder  the copy of the project in the volume of the snapshots
     * @param  array<string, string>  $namedFiles  the texts of the files of the project the agent named, by path
     * @param  list<string>  $projectNames  the names a tool that reads those files hides in what it writes
     * @return ContainerResult
     */
    public function resultOf(
        PluginRelease $release,
        array $command,
        array $input,
        Option $snapshotFolder = new None(),
        array $namedFiles = [],
        array $projectNames = [],
    ): ContainerResult {
        $environment = new EnvironmentVariableBag()
            ->with('FILES', self::packed((object) $this->filesOf($release)));

        foreach (self::piecesOf((object) $input) as $number => $piece) {
            $environment = $environment->with("INPUT_{$number}", $piece);
        }

        if ($namedFiles !== []) {
            $environment = $environment->with('JOURNAL_PROJECT_NAMES', (string) json_encode($projectNames));

            foreach (self::piecesOf((object) array_map(base64_encode(...), $namedFiles)) as $number => $piece) {
                $environment = $environment->with("NAMED_{$number}", $piece);
            }
        }

        $line = str_replace(
            [PluginToolDescription::INPUT, PluginToolDescription::PROJECT, PluginToolDescription::FILES],
            [self::INPUT_FILE, self::PROJECT_FOLDER, self::NAMED_FOLDER],
            $command,
        );

        $mounts = $snapshotFolder
            ->map(static fn (string $folder): array => [
                MountSource::of(CheckoutSnapshotter::VOLUME)->folder($folder)->readOnlyAt(self::PROJECT_FOLDER),
            ])
            ->getOrElse([]);

        $start = ContainerStart::shortLived(CodeCommandmentsChecker::IMAGE, $environment, $mounts)
            ->withCommand($line)
            ->isolatedWithin(ContainerLimit::of(cores: 1, memory: 1))
            ->withLogOf(self::LOG_MEGABYTES);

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
        $files = [];

        foreach (PluginManifest::of($release->manifest)->files as $path) {
            if (str_starts_with($path, self::TOOLS_FOLDER)) {
                $files[$path] = base64_encode($this->disk->contentOf($release->digest, $path));
            }
        }

        return $files;
    }

    /**
     * The values as one short text; refused when they are too large for the container.
     */
    private static function packed(object $values): string
    {
        $pieces = self::piecesOf($values);

        if (count($pieces) > 1) {
            throw PluginRefused::toolTooLarge();
        }

        return $pieces[0];
    }

    /**
     * The values as pieces of text that each fit in an environment variable; refused when there are too many.
     *
     * @param  object  $values
     * @return list<string>
     */
    private static function piecesOf(object $values): array
    {
        $packed = base64_encode((string) gzencode(json_encode($values, JSON_THROW_ON_ERROR)));
        $pieces = str_split($packed, self::PACKED_BYTES_LIMIT);

        if (count($pieces) > self::INPUT_PIECES_LIMIT) {
            throw PluginRefused::toolTooLarge();
        }

        return $pieces;
    }
}
