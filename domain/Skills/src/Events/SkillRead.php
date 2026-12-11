<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

use App\Engine\Actors\Contracts\ActorActivity;
use App\Http\Enums\Icon;

/**
 * An actor read a skill for the first time.
 */
final readonly class SkillRead implements ActorActivity, SkillEvent
{
    public function __construct(public string $skillId, public string $readerId, public string $name) {}

    public function actorId(): string
    {
        return $this->readerId;
    }

    public function activityLine(): string
    {
        return "Read the skill {$this->name}";
    }

    public function activityIcon(): Icon
    {
        return Icon::Skills;
    }

    /**
     * @return array<string, string>
     */
    public function activityDetails(): array
    {
        return [];
    }
}
