<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\DiscardUpload;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Policies\UploadPolicy;

/**
 * @extends DocumentCommand<null>
 */
#[HandledBy(DiscardUploadHandler::class)]
#[Authorize(UploadPolicy::class, AccessType::Edit)]
final readonly class DiscardUploadCommand extends DocumentCommand
{
    public function __construct(
        public string $uploadId,
    ) {}
}
