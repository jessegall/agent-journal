<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Processes\Enums\Tone;
use Domain\Chat\Data\MarkSnapshot;
use Domain\Chat\Data\MarkSubject;

/**
 * What an agent did that its chat marks: read a skill, or saved, revised or weighed a memory.
 *
 * @deprecated
 */
enum ActivityMarkType: string
{
    case SkillRead = 'skill_read';
    case MemorySaved = 'memory_saved';
    case MemoryRevised = 'memory_revised';
    case MemoryWeighed = 'memory_weighed';

    /**
     * The mark's line in the chat: what happened, with its subject shown after it as the mark's value.
     */
    public function line(): string
    {
        return match ($this) {
            self::SkillRead => 'Skill loaded',
            self::MemorySaved => 'Memory saved',
            self::MemoryRevised => 'Memory revised',
            self::MemoryWeighed => 'Memory weighed',
        };
    }

    /**
     * The mark's value: the skill, or the memory by its number.
     */
    public function valueOf(string $subject): string
    {
        return match ($this) {
            self::SkillRead => $subject,
            self::MemorySaved, self::MemoryRevised, self::MemoryWeighed => "#{$subject}",
        };
    }

    /**
     * What a mark of this kind shows: its line, the icon of what it is about, the word for what was done, and the skill
     * a skill mark's dialog shows.
     */
    public function snapshotOf(string $subject): MarkSnapshot
    {
        [$icon, $status, $markSubject] = match ($this) {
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

        $line = $this->line();
        $value = $this->valueOf($subject);

        return MarkSnapshot::bounded(
            $line,
            $icon,
            Tone::Neutral,
            $status,
            StateMark::Done,
            '',
            null,
            CardWidth::Fitted,
            $markSubject,
            $value,
        );
    }
}
