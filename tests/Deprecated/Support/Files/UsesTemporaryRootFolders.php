<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Files;

use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Support\Facades\File;

/**
 * Points a root folder of the file funnel at a temporary folder of this test's own, under the system's temporary folder
 * with the ParaTest worker's token, and gives the test a fresh FileService reading there; the folders are removed after
 * the test.
 */
trait UsesTemporaryRootFolders
{
    /**
     * @var list<string>
     */
    private array $temporaryRootFolders = [];

    /**
     * Makes the root folder's temporary folder and points the root folder at it; the real path of the folder is returned.
     */
    protected function useTemporaryFolderFor(RootFolder $rootFolder): string
    {
        $token = getenv('TEST_TOKEN') ?: 'alone';
        $folder = sys_get_temp_dir()."/rootFolder-{$rootFolder->value}-{$token}-".bin2hex(random_bytes(6));
        File::makeDirectory($folder, $rootFolder->folderMode(), true);
        $real = (string) realpath($folder);
        $this->temporaryRootFolders[] = $real;
        config([$rootFolder->rootSetting() => $real]);
        $this->app->forgetInstance(FileService::class);

        if ($rootFolder === RootFolder::Project) {
            $this->keepDriverPins($real);
        }

        return $real;
    }

    /**
     * A project moved to a temporary folder is still this journal's, which pins each driver in its image folder's
     * VERSION file.
     */
    private function keepDriverPins(string $project): void
    {
        foreach (File::glob(base_path('.docker/drivers/*/VERSION')) as $pin) {
            $kept = $project.'/'.substr($pin, strlen(base_path()) + 1);
            File::ensureDirectoryExists(dirname($kept));
            File::copy($pin, $kept);
        }
    }

    protected function tearDownUsesTemporaryRootFolders(): void
    {
        foreach ($this->temporaryRootFolders as $folder) {
            File::deleteDirectory($folder);
        }
    }
}
