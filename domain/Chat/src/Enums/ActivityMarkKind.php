<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

/**
 * What an agent did that its chat marks: read a skill, or saved, revised or weighed a memory.
 */
enum ActivityMarkKind: string
{
    case SkillRead = 'skill_read';
    case MemorySaved = 'memory_saved';
    case MemoryRevised = 'memory_revised';
    case MemoryWeighed = 'memory_weighed';

    /**
     * The mark's line in the chat, naming its subject: the skill, or the memory by its number.
     */
    public function line(string $subject): string
    {
        return match ($this) {
            self::SkillRead => "Read the skill {$subject}",
            self::MemorySaved => "Saved memory {$subject}",
            self::MemoryRevised => "Revised memory {$subject}",
            self::MemoryWeighed => "Weighed memory {$subject}",
        };
    }
}
