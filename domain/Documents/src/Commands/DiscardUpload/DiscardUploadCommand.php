<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\DiscardUpload;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Policies\UploadPolicy;

/**
 * @extends DocumentCommand<null>
 */
#[Authorize(UploadPolicy::class, AccessType::Update)]
final readonly class DiscardUploadCommand extends DocumentCommand
{
    public function __construct(
        public string $uploadId,
    ) {}
}
