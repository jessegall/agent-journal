<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CommitUpload;

use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Commands\Support\ResolvesUploads;
use Domain\Documents\Models\TextUpload;

/**
 * @deprecated
 */
final readonly class CommitUploadHandler extends DocumentCommandHandler
{
    use ResolvesUploads;

    public function handle(CommitUploadCommand $command): TextUpload
    {
        $upload = $this->unexpiredUpload($command->uploadId);

        $upload->seal($upload->body);

        return $upload;
    }
}
