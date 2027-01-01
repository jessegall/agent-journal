<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateUpload;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Support\Carbon;

#[Handles(CreateUploadCommand::class)]
final readonly class CreateUploadHandler extends CommandHandler
{
    /**
     * Creates the actor's upload in the inbox.
     */
    public function handle(CreateUploadCommand $command, Inbox $inbox, Actor $actor, CreateUploadData $data): Upload
    {
        $upload = $inbox->addUpload($actor, $data);

        if ($command->expiresUnlessNamed) {
            $upload->expireAt(Carbon::now()->addDay());
        }

        return $upload;
    }
}
