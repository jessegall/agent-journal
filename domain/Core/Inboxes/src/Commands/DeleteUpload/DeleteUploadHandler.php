<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\DeleteUpload;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Upload;

#[Handles(DeleteUploadCommand::class)]
final readonly class DeleteUploadHandler extends CommandHandler
{
    /**
     * Deletes the upload on behalf of a member of its inbox.
     */
    public function handle(Inbox $inbox, Upload $upload, Actor $actor): void
    {
        $upload->deleteBy($inbox, $actor);
    }
}
