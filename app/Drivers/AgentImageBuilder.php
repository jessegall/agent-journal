<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Illuminate\Filesystem\Filesystem;

/**
 * The agent image of a provider: the shared base recipe with the provider's own steps inserted at its marker, written
 * with both recipes' files and the locks of the machine's platform into a build folder.
 */
final readonly class AgentImageBuilder
{
    private const string PROVIDER_STEPS_MARKER = '# driver';

    private const string BASE_MARKER = '{{ base }}';

    private const string IMAGE_PREFIX = 'journal-agent-';

    public function __construct(
        private Filesystem $files,
        private DockerService $docker,
        private AgentImageLockReader $locks,
        private LockedFileSource $lockedFiles,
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
        $folder = storage_path("app/agent-images/{$key}/".self::digestOf($contents));

        $this->writeFolder($folder, $contents);

        return new DockerImage(self::IMAGE_PREFIX.$key, "{$folder}/Dockerfile");
    }

    /**
     * Builds the provider's agent image from its locks: every package, Node.js and npm package is put into the build
     * folder, checked against its lock, before Docker builds it without fetching anything.
     */
    public function buildFor(AccountProvider $provider): Contracts\DockerImage
    {
        $image = $this->imageFor($provider);
        $platform = $this->docker->imageMachine()->platform();
        $folder = $image->contextFolder();

        foreach ($this->locks->files($provider->resourceFolder(), $platform) as $file) {
            $this->lockedFiles->fetch($file, "{$folder}/{$file->path}");
        }

        $this->docker->buildImage($image);

        return $image;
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

        $lines = array_map(static fn (string $name, string $text): string => $name.' '.hash('sha256', $text), array_keys($contents), $contents);

        return substr(hash('sha256', implode("\n", $lines)), 0, 16);
    }
}
