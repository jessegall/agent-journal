<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\Dto\StagedFile;
use App\Drivers\Exceptions\ImageContextRefused;
use App\Engine\Docker\Contracts;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Sessions\Dto\ImageDefinition;
use App\Engine\Sessions\Dto\SourceImage;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Override;

/**
 * The agent image of a provider: the shared base recipe with the provider's own steps inserted at its marker, written
 * with both recipes' files and the locks of the machine's platform into a build folder.
 */
final readonly class AgentImageBuilder implements ProviderImageDescriber
{
    /**
     * The provider steps marker.
     */
    private const string PROVIDER_STEPS_MARKER = '# driver';

    /**
     * The base marker.
     */
    private const string BASE_MARKER = '{{ base }}';

    /**
     * The image prefix.
     */
    private const string IMAGE_PREFIX = 'journal-agent-';

    /**
     * A command name an export may have: letters, digits, dots, dashes, pluses and underscores.
     */
    private const string COMMAND_NAME = '/^[A-Za-z0-9][A-Za-z0-9._+-]*$/';

    /**
     * The start of the command names the journal keeps for its own scripts.
     */
    private const string RESERVED_PREFIX = 'journal-';

    /**
     * An absolute path of plain segments.
     */
    private const string ABSOLUTE_PATH = '#^(/[A-Za-z0-9._+-]+)+$#';

    /**
     * The mode of the private folder files are staged in.
     */
    private const int PRIVATE_FOLDER_MODE = 0700;

    public function __construct(
        private Filesystem $files,
        private DockerService $docker,
        private AgentImageLockReader $locks,
        private LockedFileSource $lockedFiles,
        private ImageKeyCalculator $keys,
        #[Config('journal.docker.agent_images_root')]
        private string $imagesRoot,
    ) {}

    /**
     * Gives the Docker image for a provider's agent program, its recipe written from the shared and the provider's own
     * files and the locks of the machine's platform.
     */
    public function imageFor(AccountProvider $provider): Contracts\DockerImage
    {
        $platform = $this->docker->imageMachine()->platform();
        $contents = $this->contentsFor($provider, $platform);
        $key = $provider->key();
        $folder = $this->imagesFolder("{$key}/".self::digestOf($contents));

        $this->writeFolder($folder, $contents);

        return new DockerImage(self::IMAGE_PREFIX.$key, "{$folder}/Dockerfile");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function definition(AccountProvider $provider): ImageDefinition
    {
        $platform = $this->docker->imageMachine()->platform();
        $contents = $this->contentsFor($provider, $platform);
        $recipe = $this->imageFor($provider);

        $inputs = [
            'platform' => $platform,
            'base' => $this->locks->base($platform),
            'recipes' => $contents,
            'files' => [],
            'locks' => [],
        ];

        $key = $this->keys->provider($inputs);

        return ImageDefinition::of($key, '/', [], $recipe);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prepare(AccountProvider $provider, ImageDefinition $definition): void
    {
        $platform = $this->docker->imageMachine()->platform();
        $folder = $definition->recipe->contextFolder();

        foreach ($this->locks->files($provider->resourceFolder(), $platform) as $file) {
            $this->lockedFiles->fetch($file, "{$folder}/{$file->path}");
        }
    }

    /**
     * An image of one recipe and the files it copies, written into a context of its own: every file a regular one,
     * staged into a private folder, checked against its digest and its mode, and refused when it leaves the context
     * or is named twice.
     *
     * @param  string  $tag
     * @param  string  $recipe
     * @param  list<StagedFile>  $files
     * @return Contracts\DockerImage
     *
     * @throws ImageContextRefused
     */
    public function installImage(string $tag, string $recipe, array $files): Contracts\DockerImage
    {
        $folder = $this->publishContext($recipe, $files);

        return new DockerImage($tag, "{$folder}/Dockerfile");
    }

    /**
     * An agent image of the provider with the folder of each part copied in, and the named programs of the parts linked
     * into /opt/exports on the PATH; the provider image as it is when there are no parts and no exports.
     *
     * @param  string  $tag
     * @param  SourceImage  $provider
     * @param  list<SourceImage>  $sources
     * @param  array<string, string>  $exports  each command name with the absolute path of its program
     * @param  list<string>  $baseCommands  the commands the provider image already has
     * @return Contracts\DockerImage
     *
     * @throws ImageContextRefused
     */
    public function assembledImage(
        string $tag,
        SourceImage $provider,
        array $sources,
        array $exports,
        array $baseCommands,
    ): Contracts\DockerImage {
        $this->assertExports($sources, $exports, $baseCommands);

        $stageLines = self::stageLinesOf($sources);
        $copyLines = self::copyLinesOf($sources);
        $exportLines = implode(self::exportSteps($exports));

        $recipe = <<<DOCKERFILE
            {$stageLines}FROM {$provider->reference}
            {$copyLines}{$exportLines}USER agent
            WORKDIR /home/agent

            DOCKERFILE;

        return $this->installImage($tag, $recipe, []);
    }

    /**
     * The recipe lines that start a stage from each source, named by its position.
     *
     * @param  list<SourceImage>  $sources
     * @return string
     */
    private static function stageLinesOf(array $sources): string
    {
        $lines = [];

        foreach ($sources as $index => $source) {
            $lines[] = "FROM {$source->reference} AS part{$index}\n";
        }

        return implode($lines);
    }

    /**
     * The recipe lines that copy the folder of each source out of its stage.
     *
     * @param  list<SourceImage>  $sources
     * @return string
     */
    private static function copyLinesOf(array $sources): string
    {
        $lines = [];

        foreach ($sources as $index => $source) {
            $lines[] = "COPY --from=part{$index} {$source->folder}/ {$source->folder}/\n";
        }

        return implode($lines);
    }

    /**
     * The recipe lines, each ending in its line break, that link every exported program into /opt/exports, one step as each costs a container, and put
     * that folder last on the PATH; none without exports.
     *
     * @param  array<string, string>  $exports
     * @return list<string>
     */
    private static function exportSteps(array $exports): array
    {
        if ($exports === []) {
            return [];
        }

        ksort($exports);

        $steps = [
            'mkdir -p /opt/exports',
        ];

        foreach ($exports as $alias => $absolute) {
            $steps[] = "ln -s {$absolute} /opt/exports/{$alias}";
        }

        $links = implode(" \\\n && ", $steps);

        return [
            "USER root\n",
            "RUN {$links}\n",
            "ENV PATH=\$PATH:/opt/exports\n",
        ];
    }

    /**
     * Refuses an export that is no plain name, that the journal keeps, that the base image or another export already
     * has, or whose program does not lie inside a copied part.
     *
     * @param  list<SourceImage>  $sources
     * @param  array<string, string>  $exports
     * @param  list<string>  $baseCommands
     * @return void
     *
     * @throws ImageContextRefused
     */
    private function assertExports(array $sources, array $exports, array $baseCommands): void
    {
        $seen = [];

        foreach ($exports as $alias => $absolute) {
            $alias = (string) $alias;

            $isPlainName = preg_match(self::COMMAND_NAME, $alias) === 1 && ! str_starts_with(
                $alias,
                self::RESERVED_PREFIX,
            );

            if (! $isPlainName) {
                throw ImageContextRefused::exportName($alias);
            }

            $name = strtolower($alias);

            if (in_array($alias, $baseCommands, true) || isset($seen[$name])) {
                throw ImageContextRefused::exportTaken($alias);
            }

            $seen[$name] = true;

            if (! self::liesInSource($sources, $absolute)) {
                throw ImageContextRefused::exportOutside($alias, $absolute);
            }
        }
    }

    /**
     * Whether the path names a program inside the folder of one of the parts, never the folder itself or its bin.
     *
     * @param  list<SourceImage>  $sources
     * @param  string  $path
     * @return bool
     */
    private static function liesInSource(array $sources, string $path): bool
    {
        $isProgramPath = preg_match(self::ABSOLUTE_PATH, $path) === 1
            && ! str_contains("{$path}/", '/../')
            && ! str_ends_with($path, '/bin');

        if (! $isProgramPath) {
            return false;
        }

        return array_any($sources, static fn (SourceImage $source): bool => str_starts_with($path, "{$source->folder}/"));
    }

    /**
     * Writes the recipe and the files into the context folder named after them, staging them in a private folder that
     * is removed whatever happens; a context written before is used as it is.
     *
     * @param  string  $recipe
     * @param  list<StagedFile>  $files
     * @return string
     *
     * @throws ImageContextRefused
     */
    private function publishContext(string $recipe, array $files): string
    {
        $this->assertDestinations($files);

        $folder = $this->imagesFolder('contexts/'.self::contextDigestOf($recipe, $files));

        if ($this->files->exists("{$folder}/Dockerfile")) {
            return $folder;
        }

        $staging = $this->imagesFolder('staging/'.Str::ulid());

        try {
            $this->files->ensureDirectoryExists($staging, self::PRIVATE_FOLDER_MODE);

            foreach ($files as $file) {
                $this->stage($file, $staging);
            }

            $this->files->put("{$staging}/Dockerfile", $recipe);
            $this->files->ensureDirectoryExists(dirname($folder));
            $this->files->moveDirectory($staging, $folder);
        } finally {
            $this->files->deleteDirectory($staging);
        }

        return $folder;
    }

    /**
     * Copies one regular file into the staging folder with its mode, and refuses it when its bytes or its mode are
     * not what was expected.
     *
     * @param  StagedFile  $file
     * @param  string  $staging
     *
     * @throws ImageContextRefused
     */
    private function stage(StagedFile $file, string $staging): void
    {
        if ($this->files->type($file->source) !== 'file') {
            throw ImageContextRefused::notRegular($file->source);
        }

        if (! in_array($file->mode, StagedFile::MODES, true)) {
            throw ImageContextRefused::mode($file->destination, $file->mode);
        }

        $target = "{$staging}/{$file->destination}";

        $this->files->ensureDirectoryExists(dirname($target));
        $this->files->copy($file->source, $target);
        $this->files->chmod($target, (int) octdec($file->mode));

        if (! $this->isIntact($file, $target)) {
            throw ImageContextRefused::changed($file->destination);
        }
    }

    /**
     * Whether it is intact.
     */
    private function isIntact(StagedFile $file, string $target): bool
    {
        return $this->files->hash($target, 'sha256') === $file->digest && $this->files->chmod($target) === $file->mode;
    }

    /**
     * Refuses a destination that is absolute, leaves the context or is named twice.
     *
     * @param  list<StagedFile>  $files
     * @return void
     *
     * @throws ImageContextRefused
     */
    private function assertDestinations(array $files): void
    {
        $seen = [];

        foreach ($files as $file) {
            if (self::isEscaping($file->destination)) {
                throw ImageContextRefused::escaping($file->destination);
            }

            if (isset($seen[$file->destination]) || $file->destination === 'Dockerfile') {
                throw ImageContextRefused::duplicate($file->destination);
            }

            $seen[$file->destination] = true;
        }
    }

    /**
     * Whether a destination is absolute, empty or holds a segment that is empty or leaves its folder.
     */
    private static function isEscaping(string $destination): bool
    {
        $segments = explode('/', $destination);
        $plainSegments = array_filter($segments, self::isPlainSegment(...));

        return str_starts_with($destination, '/') || count($plainSegments) < count($segments);
    }

    /**
     * Whether a segment of a path names a file or folder, rather than nothing, the folder itself or its parent.
     */
    private static function isPlainSegment(string $segment): bool
    {
        return strlen($segment) > 0 && $segment !== '.' && $segment !== '..';
    }

    /**
     * A folder under the one agent images are written in.
     */
    private function imagesFolder(string $path): string
    {
        return "{$this->imagesRoot}/{$path}";
    }

    /**
     * The digest of a context: its recipe and each file by destination, mode and the digest of its bytes.
     *
     * @param  string  $recipe
     * @param  list<StagedFile>  $files
     * @return string
     */
    private static function contextDigestOf(string $recipe, array $files): string
    {
        $lines = ['Dockerfile '.hash('sha256', $recipe)];

        foreach ($files as $file) {
            $lines[] = "{$file->destination} {$file->mode} {$file->digest}";
        }

        sort($lines);

        return hash('sha256', implode("\n", $lines));
    }

    /**
     * The image's files by name: the shared ones, the provider's own, the locks of the platform and the recipe that
     * joins both on the locked base.
     *
     * @param  AccountProvider  $provider
     * @param  string  $platform
     * @return array<string, string>
     */
    private function contentsFor(AccountProvider $provider, string $platform): array
    {
        $base = __DIR__.'/resources';
        $providerFolder = $provider->resourceFolder();
        $baseFiles = $this->filesIn($base);
        $localFiles = $this->filesIn($providerFolder);

        $lockTexts = $this->locks->texts($providerFolder, $platform);

        $contents = [
            ...$baseFiles,
            ...$localFiles,
            ...$lockTexts,
        ];

        $dockerfile = $this->dockerfileFor($base, $providerFolder);

        $contents['Dockerfile'] = str_replace(self::BASE_MARKER, $this->locks->base($platform), $dockerfile);

        return $contents;
    }

    /**
     * Writes the files into the build folder.
     *
     * @param  string  $folder
     * @param  array<string, string>  $contents
     */
    private function writeFolder(string $folder, array $contents): void
    {
        $this->files->ensureDirectoryExists($folder);

        foreach ($contents as $name => $text) {
            $path = "{$folder}/{$name}";

            $this->files->ensureDirectoryExists(dirname($path));

            $this->files->put($path, $text);
        }
    }

    /**
     * Reads the text of every file in a folder, by file name.
     *
     * @param  string  $folder
     * @return array<string, string>
     */
    private function filesIn(string $folder): array
    {
        $contents = [];

        foreach ($this->files->files($folder) as $file) {
            $contents[$file->getFilename()] = $this->files->get($file->getPathname());
        }

        return $contents;
    }

    /**
     * Gives the shared Dockerfile with the provider's own steps put in.
     */
    private function dockerfileFor(string $base, string $providerFolder): string
    {
        $steps = trim($this->files->get("{$providerFolder}/Dockerfile"));

        return str_replace(self::PROVIDER_STEPS_MARKER, $steps, $this->files->get("{$base}/Dockerfile"));
    }

    /**
     * Gives a short digest of the files' names and texts, the same for the same files.
     *
     * @param  array<string, string>  $contents
     * @return string
     */
    private static function digestOf(array $contents): string
    {
        ksort($contents);

        $lines = array_map(
            static fn (string $name, string $text): string => $name.' '.hash('sha256', $text),
            array_keys($contents),
            $contents,
        );

        return substr(hash('sha256', implode("\n", $lines)), 0, 16);
    }
}
