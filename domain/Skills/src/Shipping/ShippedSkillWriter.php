<?php

declare(strict_types=1);

namespace Domain\Skills\Shipping;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Skills\Commands\RemoveShippedSkill\RemoveShippedSkillCommand;
use Domain\Skills\Commands\WriteShippedSkill\WriteShippedSkillCommand;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Models\Skill;

/**
 * Keeps the skills the journal ships as this version has them, but for what a user changed, in the name of its first owner.
 */
final readonly class ShippedSkillWriter
{
    public function __construct(
        private ShippedSkillReader $reader,
        private CurrentActor $current,
        private CommandBus $commands,
        private JournalOwners $owners,
    ) {}

    /**
     * Writes each shipped skill that differs from this version and takes away those it no longer ships; nothing before
     * the journal has a user.
     */
    public function write(): void
    {
        $shipped = $this->reader->all();
        $changed = array_values(array_filter($shipped, self::isChanged(...)));
        $keys = array_map(static fn (ShippedSkillData $skill): string => $skill->key, $shipped);
        $stale = Skill::query()->unchanged()->shippedOutside($keys)->textsOf('id');

        if ($changed === [] && $stale === []) {
            return;
        }

        foreach ($this->owners->first() as $owner) {
            $this->current->actingAs($owner->actorId(), fn () => $this->writeEach($changed, $stale));
        }
    }

    /**
     * Writes the skills and takes away the stale ones, as the acting user.
     *
     * @param  list<ShippedSkillData>  $skills
     * @param  list<string>  $staleIds
     */
    private function writeEach(array $skills, array $staleIds): void
    {
        foreach ($skills as $skill) {
            $this->commands->dispatch(new WriteShippedSkillCommand($skill));
        }

        foreach ($staleIds as $skillId) {
            $this->commands->dispatch(new RemoveShippedSkillCommand($skillId));
        }
    }

    /**
     * Whether the journal still has to write the skill: one it has not yet, or one that differs from this version.
     */
    private static function isChanged(ShippedSkillData $shipped): bool
    {
        return Skill::query()->withRemoved()->shippedAs($shipped->key)->option()
            ->map(static fn (Skill $skill): bool => $skill->isBehindShipped(Skill::versionOf($shipped)))
            ->getOrElse(true);
    }
}
