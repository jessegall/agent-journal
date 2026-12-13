<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\UpdateUpload;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Upload;

#[Handles(UpdateUploadCommand::class)]
final readonly class UpdateUploadHandler extends CommandHandler
{
    /**
     * Shares the upload on behalf of a member of its inbox.
     */
    public function handle(Inbox $inbox, Upload $upload, Actor $actor): Upload
    {
        $inbox->assertMember($actor);

        $upload->share();

        return $upload;
    }
}
