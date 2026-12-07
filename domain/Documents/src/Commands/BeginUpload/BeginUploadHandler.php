<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\BeginUpload;

use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Support\UploadStore;

final readonly class BeginUploadHandler extends DocumentCommandHandler
{
    public function __construct(private UploadStore $uploads) {}

    public function handle(BeginUploadCommand $command): TextUpload
    {
        return $this->uploads->begin($command->type, $command->bytes, $command->digest, $command->owner());
    }
}
