<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Uploads;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Dto\Mount;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Domain\Core\Inboxes\Resources\UploadResource;

/**
 * The folders of uploaded files an agent's container holds, and where it finds one file: the shared folder and the
 * folder of each of its inboxes that holds files.
 */
final readonly class UploadMountResolver
{
    public function __construct(
        private InboxesApi $inboxes,
        private Filesystem $files,
        #[Config('journal.uploads.root')]
        private string $root,
        #[Config('journal.uploads.container_root')]
        private string $containerRoot,
    ) {}

    /**
     * The mounts for the folders the agent's files lie in, each made when it is not there yet, as Docker binds only a
     * folder that exists; every turn of the agent gives the same, so its container stays while its files do.
     *
     * @param  Actor  $agent
     * @return list<Mount>
     */
    public function mountsFor(Actor $agent): array
    {
        $folders = $this->inboxes->uploadFoldersOf($agent);

        return array_map($this->folderMount(...), $folders);
    }

    /**
     * Where the agent's container finds the uploaded file.
     */
    public function containerPathOf(UploadResource $upload): string
    {
        return "{$this->containerRoot}/{$upload->storedPath}";
    }

    /**
     * The mount of a folder of the uploads volume at the same place under the container's uploads folder.
     */
    private function folderMount(string $folder): Mount
    {
        $this->files->ensureDirectoryExists("{$this->root}/{$folder}");

        return Mount::from([
            'source' => "{$this->root}/{$folder}",
            'target' => "{$this->containerRoot}/{$folder}",
            'isReadOnly' => false,
        ]);
    }
}
