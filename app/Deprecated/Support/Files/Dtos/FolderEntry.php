<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files\Dtos;

use App\Deprecated\Support\Files\Enums\EntryType;
use Spatie\LaravelData\Dto;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Dtos\FileStat;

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
