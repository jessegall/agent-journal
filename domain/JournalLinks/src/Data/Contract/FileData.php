<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data\Contract;

use App\Engine\Data\JournalData;
use Domain\Core\Inboxes\Contracts\UploadContract;

/**
 * A file of a message, as another journal is told of it before it gets it.
 */
final class FileData extends JournalData
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly int $size,
        public readonly string $type,
    ) {}

    /**
     * What is told of the file.
     */
    public static function of(UploadContract $file): self
    {
        return new self($file->id, $file->name, $file->size, $file->mimeType);
    }
}
