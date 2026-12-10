<?php

declare(strict_types=1);

namespace App\Support\Files\Dtos;

use App\Support\Files\Enums\EntryType;
use Spatie\LaravelData\Dto;

/**
 * One entry of a listed folder: its path, what it is, and its fingerprint, so a caller need not stat it again. A
 * link's fingerprint is the link's own, never its target's.
 *
 * @deprecated
 */
final class FolderEntry extends Dto
{
    public function __construct(
        public readonly FilePath $path,
        public readonly EntryType $type,
        public readonly FileStat $stat,
    ) {}

    public function name(): string
    {
        return basename($this->path->relative);
    }

    public function isFolder(): bool
    {
        return $this->type === EntryType::Folder;
    }

    public function isFile(): bool
    {
        return $this->type === EntryType::File;
    }
}
