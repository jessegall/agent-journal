<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\ShareUpload;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Upload;

#[Handles(ShareUploadCommand::class)]
final readonly class ShareUploadHandler extends CommandHandler
{
    /**
     * Shares the upload on behalf of a member of its inbox.
     */
    public function handle(Upload $upload): Upload
    {
        $upload->share();

        return $upload;
    }
}
