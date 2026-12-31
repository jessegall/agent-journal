<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Dto\CheckImage;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\PluginToolCaller;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\PluginRelease;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Arr;

/**
 * Runs the command of a tool in a container of its own, without network or keys, with the plugin's files under tools/ and
 * the fields the agent gave.
 */
final readonly class PluginToolContainer
{
    /**
     * The image a tool runs in when its plugin brings none.
     */
    public const string IMAGE = 'journal-plugin-tool';

    private const string DOCKERFILE = 'domain/Plugins/resources/tool/Dockerfile';

    private const string TOOLS_FOLDER = 'tools/';

    /**
     * The files that make the script which writes the input in an image a plugin brings, in their order.
     */
    private const array INPUT_SCRIPT = [
        'domain/Plugins/resources/tool/lib/pieces.sh',
        'domain/Plugins/resources/tool/input.sh',
    ];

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
     * Where the container sees the copy of the project the calling agent works in.
     */
    public const string COPY_FOLDER = '/copy';

    /**
     * Where the container sees the folder the plugin keeps in the project.
     */
    public const string DATA_FOLDER = '/data';

    /**
     * Where the container sees what the scans of the project remember.
     */
    public const string MEMORY_FOLDER = '/cache';

    /**
     * A word that takes the value of a field the agent gave.
     */
    private const string INPUT_FIELD = '/\{input\.([A-Za-z0-9_]+)\}/';

    /**
     * The seconds the first fetch of a plugin's image may take.
     */
    private const int FETCH_SECONDS_LIMIT = 300;

    /**
     * The seconds an agent waits for a tool.
     */
    private const int SECONDS_LIMIT = 25;

    /**
     * The most environment variables one input is split into.
     */
    private const int INPUT_PIECES_LIMIT = 8;

    /**
     * The megabytes of what a command prints that Docker keeps: a dashboard of its largest size, written as a log.
     */
    private const int LOG_MEGABYTES = 4;

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private PluginReleaseDisk $disk,
        private DockerService $docker,
        private PluginContainerPreparer $preparer,
        private Filesystem $filesystem,
    ) {}

    /**
     * How the command ended. Of the snapshots it sees only the folder it is given, never the copy of another project.
     *
     * @param  PluginRelease  $release
     * @param  non-empty-list<string>  $command
     * @param  array<string, mixed>  $input
     * @param  Option<string>  $snapshotFolder  the copy of the project in the volume of the snapshots
     * @param  array<string, string>  $namedFiles  the texts of the files of the project the agent named, by path
     * @param  list<string>  $projectNames  the names a tool that reads files of the project hides in what it writes
     * @param  Option<PluginToolCaller>  $caller  the agent that called the tool; none for a command of the journal
     * @param  Option<CheckImage>  $image  the image of the plugin's scanner, in which its tools then run
     * @return ContainerResult
     */
    public function resultOf(
        PluginRelease $release,
        array $command,
        array $input,
        Option $snapshotFolder = new None(),
        array $namedFiles = [],
        array $projectNames = [],
        Option $caller = new None(),
        Option $image = new None(),
    ): ContainerResult {
        $environment = new EnvironmentVariableBag()
            ->with('FILES', self::packed((object) $this->filesOf($release)));

        $writesInput = $image->isDefined() && str_contains(implode(' ', $command), PluginToolDescription::INPUT);

        foreach (self::inputPiecesOf((object) $input, $writesInput) as $number => $piece) {
            $environment = $environment->with("INPUT_{$number}", $piece);
        }

        if ($namedFiles !== [] || self::readsCopy($caller)) {
            $environment = $environment->with('JOURNAL_PROJECT_NAMES', (string) json_encode($projectNames));
        }

        if ($namedFiles !== []) {
            $named = PackedFiles::of((object) array_map(base64_encode(...), $namedFiles), JSON_THROW_ON_ERROR);

            foreach (self::piecesOf($named) as $number => $piece) {
                $environment = $environment->with("NAMED_{$number}", $piece);
            }
        }

        $line = self::wordsOf($command, $input, $caller);

        $mounts = $snapshotFolder
            ->map(static fn (string $folder): array => [
                MountSource::of(CheckoutSnapshotter::VOLUME)->folder($folder)->readOnlyAt(self::PROJECT_FOLDER),
            ])
            ->getOrElse([]);

        $writtenVolumes = [];

        foreach ($caller as $calling) {
            $environment = $environment->with('JOURNAL_AGENT', $calling->actorId)
                ->with('JOURNAL_PROJECT', $calling->projectId)
                ->with('JOURNAL_AGENTS_AT_WORK', implode(' ', $calling->actorIdsAtWork));

            $mounts = [...$mounts, ...$calling->copyMounts];

            foreach ($calling->data as $data) {
                $mounts[] = $data->mountAt(self::DATA_FOLDER, false);

                $writtenVolumes[] = $data;
            }

            foreach ($calling->memory as $memory) {
                $mounts[] = $memory->mountAt(self::MEMORY_FOLDER, false);

                $writtenVolumes[] = $memory;

                $environment = $environment->with('XDG_CACHE_HOME', self::MEMORY_FOLDER);
            }
        }

        $start = ContainerStart::shortLived(self::IMAGE, $environment, $mounts);

        foreach ($image as $own) {
            $this->docker->fetchImage($own->image, self::FETCH_SECONDS_LIMIT);

            $start = ContainerStart::shortLived($own->image, $environment, $mounts);
        }

        if ($writesInput) {
            $start = $this->writingInput($start);
            $line = $this->behindEntrypointOf($start->image, $line);
        }

        $limited = $start->withCommand($line)
            ->isolatedWithin(ContainerLimit::of(cores: 1, memory: 1))
            ->withLogOf(self::LOG_MEGABYTES);

        $prepared = $this->preparer->prepared($limited, ...$writtenVolumes);
        $container = new ShortLivedContainer($prepared, self::SECONDS_LIMIT);

        if ($image->isEmpty()) {
            $container = $container->builtFrom(self::DOCKERFILE);
        }

        return $this->containers->run($container);
    }

    /**
     * Whether the tool reads the copy of the project its caller works in.
     *
     * @param  Option<PluginToolCaller>  $caller
     * @return bool
     */
    private static function readsCopy(Option $caller = new None()): bool
    {
        return $caller
            ->filter(static fn (PluginToolCaller $calling): bool => $calling->copyMounts !== [])
            ->isDefined();
    }

    /**
     * The same start, with our script before the command in place of the image's entrypoint.
     */
    private function writingInput(ContainerStart $start): ContainerStart
    {
        $files = array_map(
            fn (string $file): string => $this->filesystem->get(base_path($file)),
            self::INPUT_SCRIPT,
        );

        // The last word is the name the script runs under; the command follows as its arguments.
        return $start->withEntrypoint(['sh', '-c', implode("\n", $files), 'sh']);
    }

    /**
     * The command with the words the image itself starts with in front of it.
     *
     * @param  string  $image
     * @param  non-empty-list<string>  $command
     * @return non-empty-list<string>
     */
    private function behindEntrypointOf(string $image, array $command): array
    {
        foreach ($this->docker->inspectImage($image) as $inspection) {
            foreach ($inspection->entrypoint() as $words) {
                return [...$words, ...$command];
            }
        }

        return $command;
    }

    /**
     * The command with its places filled in. A word that names a field the agent left out is left out, and one that
     * names a list is there once for each of its items.
     *
     * @param  non-empty-list<string>  $command
     * @param  array<string, mixed>  $input
     * @param  Option<PluginToolCaller>  $caller
     * @return non-empty-list<string>
     */
    private static function wordsOf(array $command, array $input, Option $caller = new None()): array
    {
        $places = [
            PluginToolDescription::INPUT => self::INPUT_FILE,
            PluginToolDescription::PROJECT => self::PROJECT_FOLDER,
            PluginToolDescription::FILES => self::NAMED_FOLDER,
            PluginToolDescription::COPY => self::COPY_FOLDER,
            PluginToolDescription::DATA => self::DATA_FOLDER,
            PluginToolDescription::REPORT => self::DATA_FOLDER.'/report.json',
        ];

        foreach ($caller as $calling) {
            $places[PluginToolDescription::AGENT] = $calling->actorId;
            $places[PluginToolDescription::AGENTS] = implode(',', $calling->actorIdsAtWork);
            $places[PluginToolDescription::PROJECT_ID] = strtolower($calling->projectId);
        }

        $arguments = array_map(
            static fn (string $word): array => self::filledIn(strtr($word, $places), $input),
            array_slice($command, 1),
        );

        return [strtr($command[0], $places), ...array_merge(...$arguments)];
    }

    /**
     * The word with the field it names: none without the field, and one for each item of a list.
     *
     * @param  string  $word
     * @param  array<string, mixed>  $input
     * @return list<string>
     */
    private static function filledIn(string $word, array $input): array
    {
        if (preg_match(self::INPUT_FIELD, $word, $found) !== 1) {
            return [$word];
        }

        $values = array_filter(Arr::wrap($input[$found[1]] ?? []), is_scalar(...));

        return array_values(array_map(
            static fn (string|int|float|bool $value): string => str_replace($found[0], (string) $value, $word),
            $values,
        ));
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
        $pieces = self::piecesOf(PackedFiles::of($values, JSON_THROW_ON_ERROR));

        if (count($pieces) > 1) {
            throw PluginRefused::toolTooLarge();
        }

        return $pieces[0];
    }

    /**
     * The input in pieces: plain JSON for a script that cannot unpack, packed for the journal's own.
     *
     * @param  object  $input
     * @param  bool  $isPlain
     * @return list<string>
     */
    private static function inputPiecesOf(object $input, bool $isPlain): array
    {
        // JSON without the unescaped flags is ASCII only, so a piece never ends inside a character.
        $text = $isPlain
            ? json_encode($input, JSON_THROW_ON_ERROR)
            : PackedFiles::of($input, JSON_THROW_ON_ERROR);

        return self::piecesOf($text);
    }

    /**
     * The text in pieces that each fit in an environment variable; refused when there are too many.
     *
     * @param  string  $text
     * @return list<string>
     */
    private static function piecesOf(string $text): array
    {
        $pieces = str_split($text, PackedFiles::BYTES_LIMIT);

        if (count($pieces) > self::INPUT_PIECES_LIMIT) {
            throw PluginRefused::toolTooLarge();
        }

        return $pieces;
    }
}
