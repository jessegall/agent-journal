<?php

declare(strict_types=1);

namespace Domain\Skills\Dtos;

use App\Engine\Data\JournalDto;
use Domain\Skills\Models\Skill;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A skill as an agent reads it, with the body of the version of its files it has in use.
 */
final class SkillReading extends JournalDto
{
    private function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $name,
        public readonly string $body,
    ) {}

    /**
     * The skill with the body the agent was given.
     */
    public static function of(Skill $skill, string $body): self
    {
        return new self($skill->id, $skill->number, $skill->name, $body);
    }
}
