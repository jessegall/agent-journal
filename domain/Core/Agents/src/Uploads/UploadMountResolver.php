<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Uploads;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Dto\Mount;
use Domain\Core\Inboxes\Dto\UploadFolder;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\UploadResource;
use Illuminate\Container\Attributes\Config;

/**
 * The folders of uploaded files an agent's container holds, and where it finds one file: the shared folder and the
 * folder of each of its inboxes that holds files.
 */
final readonly class UploadMountResolver
{
    public function __construct(
        private InboxesApi $inboxes,
        #[Config('journal.uploads.container_root')]
        private string $containerRoot,
    ) {}

    /**
     * The mounts for the folders the agent's files lie in; every turn of the agent gives the same, so its container stays
     * while its files do.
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
    private function folderMount(UploadFolder $folder): Mount
    {
        return Mount::from([
            'source' => $folder->path,
            'target' => "{$this->containerRoot}/{$folder->name}",
            'isReadOnly' => false,
        ]);
    }
}
