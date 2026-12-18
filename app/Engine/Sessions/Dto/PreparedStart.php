<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One allowed session start as the journal prepared it for delivery: the exact text of the hook reply, the instruction
 * file the agent had in use, and whether the start follows a compaction. It records what was
 * prepared, never that the program read it.
 */
final readonly class PreparedStart
{
    /**
     * @param  RunOrigin  $origin
     * @param  string  $hookId
     * @param  bool  $isFileRead  whether the instruction file could be read when the call came in
     * @param  bool  $isAfterCompaction
     * @param  Option<string>  $hook  the reply's text exactly as it was sent; none when it held nothing
     * @param  Option<string>  $file  the instruction file in use; none for an agent without one
     */
    public function __construct(
        public RunOrigin $origin,
        public string $hookId,
        public bool $isFileRead,
        public bool $isAfterCompaction,
        public Option $hook = new None(),
        public Option $file = new None(),
    ) {}

    /**
     * What a conversation keeps of the start for its dialog: the texts, and whether they could not be read.
     *
     * @return array{hook: string|null, file: string|null, unavailable: bool}
     */
    public function snapshot(): array
    {
        return [
            'hook' => $this->hook->getOrElse(null),
            'file' => $this->file->getOrElse(null),
            'unavailable' => ! $this->isFileRead,
        ];
    }
}
