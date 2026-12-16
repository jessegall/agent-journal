<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\States\ContextAccess;
use PhpOption\Option;

/**
 * One allowed session start as the journal prepared it for delivery: the exact text of the hook reply, the instruction
 * file the agent had in use, who may read them, and whether the start follows a compaction. It records what was
 * prepared, never that the program read it.
 */
final readonly class PreparedStart
{
    /**
     * @param  RunOrigin  $origin
     * @param  string  $hookId
     * @param  string  $hook  the reply's text exactly as it was sent
     * @param  Option<string>  $file  the instruction file in use; none for an agent without one
     * @param  bool  $isFileRead  whether the instruction file could be read when the call came in
     * @param  ContextAccess  $access
     * @param  bool  $isAfterCompaction
     */
    public function __construct(
        public RunOrigin $origin,
        public string $hookId,
        public string $hook,
        public Option $file,
        public bool $isFileRead,
        public ContextAccess $access,
        public bool $isAfterCompaction,
    ) {}

    /**
     * What a conversation keeps of the start for its dialog: the texts and who may read them.
     *
     * @return array{hook: string, file: string|null, subjects: list<string>, actorOnly: bool, unavailable: bool}
     */
    public function snapshot(): array
    {
        return [
            'hook' => $this->hook,
            'file' => $this->file->getOrElse(null),
            'subjects' => $this->access->subjects,
            'actorOnly' => $this->access->isActorOnly,
            'unavailable' => $this->access->isUnavailable || ! $this->isFileRead,
        ];
    }
}
