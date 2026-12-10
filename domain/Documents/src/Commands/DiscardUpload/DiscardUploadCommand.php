<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\DiscardUpload;

use Domain\Documents\DocumentCommand;

/**
 * @extends DocumentCommand<null>
 */
final readonly class DiscardUploadCommand extends DocumentCommand
{
    public function __construct(
        public string $uploadId,
    ) {}
}
