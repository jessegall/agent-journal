<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CommitUpload;

use App\Support\Data\RecordIdentity;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Policies\UploadPolicy;

/**
 * @extends DocumentCommand<RecordIdentity>
 */
#[Authorize(UploadPolicy::class, AccessType::Edit)]
final readonly class CommitUploadCommand extends DocumentCommand
{
    public function __construct(
        public string $uploadId,
    ) {}
}
