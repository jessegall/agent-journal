<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Http\Navigation\Enums\Icon;
use App\Processes\Enums\Tone;
use Domain\Chat\Data\MarkSnapshot;
use Domain\Chat\Data\MarkSubject;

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
            self::SkillRead => "Skill {$subject} loaded",
            self::MemorySaved => "Saved memory {$subject}",
            self::MemoryRevised => "Revised memory {$subject}",
            self::MemoryWeighed => "Weighed memory {$subject}",
        };
    }

    /**
     * What a mark of this kind shows: its line, the icon of what it is about, the word for what was done, and the skill
     * a skill mark's dialog shows.
     */
    public function snapshotOf(string $subject): MarkSnapshot
    {
        [$icon, $status, $about] = match ($this) {
            self::SkillRead => [
                Icon::Skills,
                'Loaded',
                new MarkSubject(MarkSubjectType::Skill, $subject),
            ],
            self::MemorySaved => [
                Icon::Memory,
                'Saved',
                null,
            ],
            self::MemoryRevised => [
                Icon::Memory,
                'Revised',
                null,
            ],
            self::MemoryWeighed => [
                Icon::Memory,
                'Weighed',
                null,
            ],
        };

        $line = $this->line($subject);

        return MarkSnapshot::bounded($line, $icon, Tone::Neutral, $status, null, '', null, CardWidth::Fitted, $about);
    }
}
