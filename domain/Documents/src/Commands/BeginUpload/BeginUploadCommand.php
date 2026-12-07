<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\BeginUpload;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectTarget;
use App\Support\Data\RecordIdentity;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Enums\UploadLimit;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Policies\UploadPolicy;

/**
 * @extends DocumentCommand<RecordIdentity>
 */
#[HandledBy(BeginUploadHandler::class)]
#[Authorize(UploadPolicy::class, AccessType::Create)]
final readonly class BeginUploadCommand extends DocumentCommand implements ProjectTarget
{
    /**
     * The most bytes a text upload holds in all.
     */
    public const int BYTE_LIMIT = UploadLimit::Total->value;

    public function __construct(
        public string $projectId,
        public UploadType $type,
        public int $bytes,
        public string $digest,
    ) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
