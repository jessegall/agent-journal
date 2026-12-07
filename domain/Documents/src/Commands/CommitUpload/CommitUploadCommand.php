<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CommitUpload;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Support\Data\RecordIdentity;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Policies\UploadPolicy;

/**
 * @extends DocumentCommand<RecordIdentity>
 */
#[HandledBy(CommitUploadHandler::class)]
#[Authorize(UploadPolicy::class, AccessType::Edit)]
final readonly class CommitUploadCommand extends DocumentCommand
{
    public function __construct(
        public string $uploadId,
    ) {}
}
