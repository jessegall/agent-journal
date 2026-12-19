<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Uploads;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Dto\Mount;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\Data\UploadFolderData;

/**
 * The folders of uploaded files an agent's container holds, and where it finds one file: the shared folder and the
 * folder of each of its inboxes that holds files.
 */
final readonly class UploadMountResolver
{
    /**
     * The folder of an agent's container that holds the uploaded files.
     */
    private const string CONTAINER_FOLDER = '/uploads';

    public function __construct(private InboxesApi $inboxes) {}

    /**
     * The mounts for the folders the agent's files lie in; every turn of the agent gives the same, so its container stays
     * while its files do.
     *
     * @param  Actor  $agent
     * @return list<Mount>
     */
    public function mountsFor(Actor $agent): array
    {
        $folders = $this->inboxes->prepareUploadFolders($agent);

        return array_map($this->folderMount(...), $folders);
    }

    /**
     * Where the agent's container finds the uploaded file.
     */
    public function containerPathOf(UploadContract $upload): string
    {
        return self::CONTAINER_FOLDER.'/'.$upload->storedPath;
    }

    /**
     * The mount of a folder of the uploads volume at the same place under the container's uploads folder.
     */
    private function folderMount(UploadFolderData $folder): Mount
    {
        return Mount::from([
            'source' => $folder->path,
            'target' => self::CONTAINER_FOLDER.'/'.$folder->name,
            'isReadOnly' => false,
        ]);
    }
}
