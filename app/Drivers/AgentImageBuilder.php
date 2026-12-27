<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Drivers\Dto\DriverLock;
use App\Engine\Files\Contracts\TemporaryFolderSource;
use App\Engine\Files\Dto\TemporaryFolder;
use App\Engine\Sessions\Dto\ImageDefinition;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * The agent image of a provider: the shared base recipe with the provider's own steps inserted at its marker, written
 * with both recipes' files and the locks of the machine's platform into a build folder.
 */
final readonly class AgentImageBuilder implements ProviderImageDescriber, TemporaryFolderSource
{
    private const string PROVIDER_STEPS_MARKER = '# driver';

    private const string BASE_MARKER = '{{ base }}';

    private const string IMAGE_PREFIX = 'journal-agent-';

    /**
     * How long, in seconds, the build folder of an image stays after its last use. It holds some 250 MB of downloads,
     * which are fetched again when it is built once more, and every change of an image makes another one.
     */
    private const int BUILD_KEPT_SECONDS = 86_400;

    /**
     * The files an image shares with a terminal, under the terminal's resources.
     */
    private const array TERMINAL_FILES = [
        'lib/texts.sh',
        'lib/signed-request.sh',
        'lib/journal-programs.sh',
        'texts.tsv',
        'lib/end-programs.sh',
        'lib/end-orphans.sh',
        'lib/container-programs.sh',
        'lib/copies-folder.sh',
        'lib/sweep-containers.sh',
        'lib/mark-line.sh',
        'lib/command-times.sh',
        'lib/command-memory.sh',
        'end-commands.sh',
        'programs/docker',
    ];

    public function __construct(
        private Filesystem $files,
        private DockerService $docker,
        private AgentImageLockReader $locks,
        private LockedFileSource $lockedFiles,
        private ImageKeyCalculator $keys,
        private AccountProviderRegistry $providers,
        #[Config('journal.docker.agent_images_root')]
        private string $imagesRoot,
    ) {}

    /**
     * The builder of the same images with the driver installed from the lock.
     */
    public function withLock(DriverLock $lock): self
    {
        return clone ($this, ['locks' => $this->locks->withLock($lock)]);
    }

    /**
     * Gives the Docker image for a provider's agent driver, its recipe written from the shared and the provider's own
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

        $key = $this->keys->keyOf('provider', $inputs);

        return ImageDefinition::of($key, self::IMAGE_PREFIX.$provider->key(), '/', [], $recipe);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function versionOf(AccountProvider $provider): string
    {
        return $this->locks->lockOf($provider)->version;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prepare(AccountProvider $provider, ImageDefinition $definition): void
    {
        $platform = $this->docker->imageMachine()->platform();
        $folder = $definition->recipe->contextFolder();

        foreach ($this->locks->files($provider, $platform) as $file) {
            $this->lockedFiles->fetch($file, "{$folder}/{$file->path}");
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function temporaryFolders(): array
    {
        $folders = [];

        foreach ($this->providers->all() as $provider) {
            $folders[] = TemporaryFolder::in($this->imagesFolder($provider->key()))
                ->keptFor(self::BUILD_KEPT_SECONDS)
                ->sinceWritten('Dockerfile');
        }

        return $folders;
    }

    /**
     * A folder under the one agent images are written in.
     */
    private function imagesFolder(string $path): string
    {
        return "{$this->imagesRoot}/{$path}";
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
        $providerFolder = $provider->files()->resourceFolder();
        $baseFiles = $this->filesIn($base);
        $localFiles = $this->filesIn($providerFolder);

        $lockTexts = $this->locks->texts($provider, $platform);

        $contents = [...$baseFiles, ...$localFiles, ...$lockTexts];

        foreach (self::TERMINAL_FILES as $file) {
            $path = base_path("resources/terminal/{$file}");

            $contents[basename($file)] = $this->files->get($path);
        }

        $contents['staying.txt'] = $this->stayingProgramsOf($provider);

        $dockerfile = $this->dockerfileFor($base, $providerFolder);

        $contents['Dockerfile'] = str_replace(self::BASE_MARKER, $this->locks->base($platform), $dockerfile);

        return $contents;
    }

    /**
     * The patterns of the driver's own programs, which stay when a command ends; nothing for a driver that names none.
     */
    private function stayingProgramsOf(AccountProvider $provider): string
    {
        $path = "{$provider->files()->terminalFolder()}/lib/staying/{$provider->key()}.txt";

        if ($this->files->exists($path)) {
            return $this->files->get($path);
        }

        return '';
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
