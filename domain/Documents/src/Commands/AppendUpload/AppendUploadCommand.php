<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\AppendUpload;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Enums\UploadLimit;
use Domain\Documents\Policies\UploadPolicy;

/**
 * @extends DocumentCommand<null>
 */
#[HandledBy(AppendUploadHandler::class)]
#[Authorize(UploadPolicy::class, AccessType::Edit)]
final readonly class AppendUploadCommand extends DocumentCommand
{
    /**
     * The most bytes one chunk of a text upload holds.
     */
    public const int CHUNK_BYTE_LIMIT = UploadLimit::Chunk->value;

    public function __construct(
        public string $uploadId,
        public int $index,
        public string $text,
        public string $digest,
    ) {}
}
