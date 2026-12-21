<?php

declare(strict_types=1);

namespace Domain\Skills\Shipping;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Models\User;
use Domain\Skills\Commands\WriteShippedSkill\WriteShippedSkillCommand;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Models\Skill;

/**
 * Keeps the skills the journal ships as they are in this version, in the name of its first owner.
 */
final readonly class ShippedSkillWriter
{
    public function __construct(
        private ShippedSkillReader $reader,
        private CurrentActor $current,
        private CommandBus $commands,
    ) {}

    /**
     * Writes each skill whose text is new; nothing before the journal has a user, or when all are up to date.
     */
    public function write(): void
    {
        $changed = array_filter($this->reader->all(), self::isChanged(...));

        if ($changed === []) {
            return;
        }

        foreach (User::query()->firstOwner()->get() as $owner) {
            $this->current->actingAs($owner->id, fn () => $this->writeEach($changed));
        }
    }

    /**
     * Writes the skills as the acting user.
     *
     * @param  array<int, ShippedSkillData>  $skills
     */
    private function writeEach(array $skills): void
    {
        foreach ($skills as $skill) {
            $this->commands->dispatch(new WriteShippedSkillCommand($skill));
        }
    }

    /**
     * Whether the journal still has to write the skill; never one whose folder a skill of a user has.
     */
    private static function isChanged(ShippedSkillData $shipped): bool
    {
        $written = Skill::query()->shippedAs($shipped->key)->option();

        return $written
            ->map(static fn (Skill $skill): bool => $skill->awaitsShipped($shipped))
            ->getOrCall(static fn (): bool => Skill::isFolderFree($shipped->skill->name));
    }
}
