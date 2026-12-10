<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\DiscardUpload;

use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Commands\Support\ResolvesUploads;

/**
 * @deprecated
 */
final readonly class DiscardUploadHandler extends DocumentCommandHandler
{
    use ResolvesUploads;

    public function handle(DiscardUploadCommand $command): void
    {
        $this->unexpiredUpload($command->uploadId)->delete();
    }
}
