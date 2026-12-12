<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

use App\Engine\Actors\Contracts\ActorActivity;
use App\Enums\Icon;
use Override;

/**
 * An actor read a skill for the first time.
 */
final readonly class SkillRead implements ActorActivity, SkillEvent
{
    public function __construct(public string $skillId, public string $readerId, public string $name) {}

    #[Override]
    public function actorId(): string
    {
        return $this->readerId;
    }

    #[Override]
    public function activityLine(): string
    {
        return "Read the skill {$this->name}";
    }

    #[Override]
    public function activityIcon(): Icon
    {
        return Icon::Book;
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    public function activityDetails(): array
    {
        return [];
    }
}
