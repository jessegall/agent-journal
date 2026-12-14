<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Docker\Contracts;
use App\Engine\Docker\Dtos\DockerImage;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Illuminate\Filesystem\Filesystem;

/**
 * The agent image of a provider: the shared base recipe with the provider's own steps inserted at its marker, written
 * with both recipes' files into a build folder.
 */
final readonly class AgentImageBuilder
{
    private const string PROVIDER_STEPS_MARKER = '# driver';

    private const string IMAGE_PREFIX = 'journal-agent-';

    public function __construct(private Filesystem $files) {}

    /**
     * Gives the Docker image for a provider's agent program, built from the shared and the provider's own files.
     */
    public function imageFor(AccountProvider $provider): Contracts\DockerImage
    {
        $contents = $this->contentsFor($provider);
        $key = $provider->key();
        $folder = storage_path("app/agent-images/{$key}/".self::digestOf($contents));

        $this->writeFolder($folder, $contents);

        return new DockerImage(self::IMAGE_PREFIX.$key, "{$folder}/Dockerfile");
    }

    /**
     * The image's files by name: the shared ones, the provider's own and the recipe that joins both.
     *
     * @param  AccountProvider  $provider
     * @return array<string, string>
     */
    private function contentsFor(AccountProvider $provider): array
    {
        $base = __DIR__.'/resources';
        $providerFolder = $provider->resourceFolder();
        $baseFiles = $this->filesIn($base);
        $localFiles = $this->filesIn($providerFolder);

        $contents = [
            ...$baseFiles,
            ...$localFiles,
        ];

        $contents['Dockerfile'] = $this->dockerfileFor($base, $providerFolder);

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
            $this->files->put("{$folder}/{$name}", $text);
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
