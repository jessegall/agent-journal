<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Carbon\CarbonImmutable;
use Illuminate\Filesystem\Filesystem;

/**
 * Removes what an image build left behind in its scratch folders, the files it staged and the contexts it packed, once
 * no build can still be using it.
 */
final readonly class ImageScratchCleaner
{
    /**
     * How long a scratch folder stays, longer than the longest build.
     */
    private const int KEPT_MINUTES_LIMIT = 60;

    /**
     * The scratch folders, relative to the storage folder.
     */
    private const array SCRATCH_FOLDERS = ['app/agent-images/staging', 'framework/docker-contexts'];

    /**
     * How many hours the build folder of an agent image stays after its last use. It holds some 250 MB of downloads, which
     * are fetched again when it is built once more, and every change of an image makes another one.
     */
    private const int BUILD_KEPT_HOURS = 24;

    public function __construct(private Filesystem $files, private AccountProviderRegistry $providers) {}

    /**
     * Removes each scratch folder older than an hour.
     */
    public function __invoke(): void
    {
        $oldest = CarbonImmutable::now()->subMinutes(self::KEPT_MINUTES_LIMIT)->getTimestamp();

        foreach (self::SCRATCH_FOLDERS as $scratch) {
            foreach ($this->foldersIn($scratch) as $folder) {
                if ($this->files->lastModified($folder) < $oldest) {
                    $this->files->deleteDirectory($folder);
                }
            }
        }

        $this->removeUnusedBuilds();
    }

    /**
     * Removes the build folder of each recipe not used for a day. A recipe is written again at every use, so its time
     * is that of the last one.
     */
    private function removeUnusedBuilds(): void
    {
        $oldest = CarbonImmutable::now()->subHours(self::BUILD_KEPT_HOURS)->getTimestamp();

        foreach ($this->providers->all() as $provider) {
            foreach ($this->foldersIn("app/agent-images/{$provider->key()}") as $folder) {
                $recipe = "{$folder}/Dockerfile";

                if ($this->files->exists($recipe) && $this->files->lastModified($recipe) < $oldest) {
                    $this->files->deleteDirectory($folder);
                }
            }
        }
    }

    /**
     * The folders inside a scratch folder of the storage; none when it is not there.
     *
     * @param  string  $scratch
     * @return array<int, string>
     */
    private function foldersIn(string $scratch): array
    {
        $folder = storage_path($scratch);

        if (! $this->files->isDirectory($folder)) {
            return [];
        }

        return $this->files->directories($folder);
    }
}
