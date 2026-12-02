<?php

declare(strict_types=1);

namespace App\Skills\Data;

use App\Models\Skills\SkillReadEntry;
use JsonSerializable;
use Spatie\LaravelData\Dto;

/**
 * One skill as one session has it, each stage on its own: the stored revision, the generated digest, whether it is
 * selected now and why not, the generation the start handed it in, whether it changed since that start, the last time
 * the agent read it whole, and whether its reading state still waits for it. A file that exists is never counted as read.
 */
final class SessionSkillStatus extends Dto implements JsonSerializable
{
    public function __construct(
        public readonly string $key,
        public readonly int|null $storedRevision,
        public readonly string|null $generatedDigest,
        public readonly bool $isSelected,
        public readonly string $selectionReason,
        public readonly string|null $handedGeneration,
        public readonly bool $hasChanged,
        public readonly SkillReadEntry|null $lastRead,
        public readonly bool $isStillToRead,
    ) {}

    /**
     * Whether the start handed the session this skill, and in which generation.
     */
    public function handedText(): string
    {
        if ($this->handedGeneration === null) {
            return 'not handed';
        }

        return "handed in {$this->handedGeneration}";
    }

    /**
     * When and how the agent last read it whole, or that it did not.
     */
    public function lastReadText(): string
    {
        if ($this->lastRead === null) {
            return 'not read';
        }

        return "{$this->lastRead->evidence->value} at {$this->lastRead->read_at->toIso8601String()}";
    }

    /**
     * @return array<string, string|int|bool|null>
     */
    public function jsonSerialize(): array
    {
        return [
            'key' => $this->key,
            'stored_revision' => $this->storedRevision,
            'generated_digest' => $this->generatedDigest,
            'selected' => $this->isSelected,
            'selection_reason' => $this->selectionReason,
            'handed_generation' => $this->handedGeneration,
            'changed_since_start' => $this->hasChanged,
            'last_read_evidence' => $this->lastRead?->evidence->value,
            'last_read_at' => $this->lastRead?->read_at->toIso8601String(),
            'still_to_read' => $this->isStillToRead,
        ];
    }
}
