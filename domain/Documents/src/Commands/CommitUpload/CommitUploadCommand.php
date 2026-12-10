<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CommitUpload;

use App\Support\Data\RecordIdentity;
use Domain\Documents\DocumentCommand;

/**
 * @extends DocumentCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class CommitUploadCommand extends DocumentCommand
{
    public function __construct(
        public string $uploadId,
    ) {}
}
