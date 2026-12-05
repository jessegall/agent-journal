<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\BeginUpload;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Projects\Contracts\ProjectCommand;
use App\Projects\Dtos\ProjectOwner;
use Domain\Documents\Enums\UploadLimit;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Policies\UploadPolicy;

/**
 * @extends Command<string>
 */
#[Authorize(UploadPolicy::class, AccessType::Create)]
final readonly class BeginUploadCommand extends Command implements ProjectCommand
{
    /**
     * The most bytes a text upload holds in all.
     */
    public const int BYTE_LIMIT = UploadLimit::Total->value;

    public function __construct(
        public UploadType $type,
        public int $bytes,
        public string $digest,
        public string $projectId,
    ) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::ofProject($this->projectId);
    }
}
