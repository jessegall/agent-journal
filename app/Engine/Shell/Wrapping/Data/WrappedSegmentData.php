<?php

declare(strict_types=1);

namespace App\Engine\Shell\Wrapping\Data;

use App\Engine\Data\JournalData;
use App\Engine\Shell\Support\FolderRemover;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * One segment of a shell line that runs inside the segment wrapper: its id and its text as the agent wrote it.
 */
final class WrappedSegmentData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $text,
    ) {}

    /**
     * This segment with the folders taken out of its text, so it reads as written inside them.
     *
     * @param  iterable<string>  $folders
     * @return self
     */
    public function withoutFolders(iterable $folders): self
    {
        return new self($this->id, FolderRemover::remove($this->text, $folders));
    }
}
