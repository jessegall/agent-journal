<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CommitUpload;

use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Support\UploadStore;

final readonly class CommitUploadHandler extends DocumentCommandHandler
{
    public function __construct(private UploadStore $uploads) {}

    public function handle(CommitUploadCommand $command): TextUpload
    {
        $uploadId = $command->uploadId;

        return $this->uploads->seal($uploadId);
    }
}
