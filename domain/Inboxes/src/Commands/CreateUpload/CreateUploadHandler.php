<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\CreateUpload;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Inboxes\Data\CreateUploadData;
use Domain\Inboxes\Models\Inbox;
use Domain\Inboxes\Models\Upload;

#[Handles(CreateUploadCommand::class)]
final readonly class CreateUploadHandler extends CommandHandler
{
    /**
     * Creates the actor's upload in the inbox.
     */
    public function handle(Inbox $inbox, Actor $actor, CreateUploadData $data): Upload
    {
        return Upload::create($inbox, $actor, $data);
    }
}
