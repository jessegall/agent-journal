<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\PrepareUploadFolders;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Data\UploadFolderData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Upload;

#[Handles(PrepareUploadFoldersCommand::class)]
final readonly class PrepareUploadFoldersHandler extends CommandHandler
{
    /**
     * Makes each folder that is not there yet.
     *
     * @param  Actor  $member
     * @return list<UploadFolderData>
     */
    public function handle(Actor $member): array
    {
        $inboxes = Inbox::query()->withMember($member)->holdingUploads()->get();
        $names = $inboxes->map(static fn (Inbox $inbox): string => $inbox->uploadFolder());

        return array_map(Upload::storedFolder(...), [Upload::SHARED_FOLDER, ...$names->values()->all()]);
    }
}
