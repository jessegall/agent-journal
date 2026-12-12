<?php

declare(strict_types=1);

namespace App\Engine\Shell\Wrapping\Data;

use App\Engine\Data\JournalData;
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
     * This segment with the agent's working folder taken out of its text, so it reads as written in that folder.
     */
    public function withoutFolder(string $folder): self
    {
        if ($folder === '') {
            return $this;
        }

        $text = str_replace([rtrim($folder, '/').'/', rtrim($folder, '/')], ['', '.'], $this->text);

        return new self($this->id, $text);
    }
}
