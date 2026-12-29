<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Contracts\ContainerExtension;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Files\FolderMaker;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Upload;
use Override;

/**
 * Gives an agent's container the folders of its uploaded files: the shared one, and the one of each of its inboxes that
 * holds files.
 */
final readonly class UploadContainerExtension implements ContainerExtension
{
    public function __construct(private ActorResolver $actors, private FolderMaker $folders) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function extend(ContainerStart $container, DriverProcessOptions $start): ContainerStart
    {
        $disk = Upload::disk();
        $extended = $container;

        foreach ($this->foldersOf($start->actorId) as $folder) {
            $this->folders->make($disk, $folder);

            $extended = $extended->withMount(Mount::readOnly($disk->path($folder), Upload::containerPathOf($folder)));
        }

        return $extended;
    }

    /**
     * The folders of the uploads disk the actor's files lie in; the same ones while its files stay, so its container does.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function foldersOf(string $actorId): array
    {
        $inboxFolders = $this->actors->findActor($actorId)->map(self::inboxFoldersOf(...))->getOrElse([]);

        return [Upload::SHARED_FOLDER, ...$inboxFolders];
    }

    /**
     * The folder of each of the actor's inboxes that holds files.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    private static function inboxFoldersOf(Actor $actor): array
    {
        $inboxes = Inbox::query()->withMember($actor)->holdingUploads()->get();

        return $inboxes->map(static fn (Inbox $inbox): string => $inbox->uploadFolder())->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prepareTurn(DriverProcessOptions $start, string $containerId): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function beforeRemoval(string $containerId): void {}
}
