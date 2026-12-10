<?php

declare(strict_types=1);

namespace Domain\Skills;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Models\Skill;
use Domain\Skills\Resources\SkillResource;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The way into the Skills domain: its reads and writes, for pages, tools, listeners, states and other domains.
 */
final readonly class SkillsStore
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The skill with the id, if there is one.
     *
     * @return Option<Skill>
     */
    public function find(string $id): Option
    {
        return Skill::findById($id);
    }

    /**
     * Gives the skill with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Skill
    {
        return Skill::query()->withId($id)->firstOrFail();
    }

    /**
     * Every skill, newest number first, for a list page to page.
     *
     * @return Builder<Skill>
     */
    public function listQuery(): Builder
    {
        return Skill::query()->newestNumberFirst();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a skill for the actor and gives back its resource.
     */
    public function create(Actor $actor, CreateSkillData $data): SkillResource
    {
        return $this->commands->dispatch(new CreateSkillCommand($actor->getKey(), $data));
    }

    /**
     * Updates the skill and gives back its resource.
     */
    public function update(Actor $actor, string $skillId, UpdateSkillData $data): SkillResource
    {
        return $this->commands->dispatch(new UpdateSkillCommand($actor->getKey(), $skillId, $data));
    }

    /**
     * Deletes the skill.
     */
    public function delete(Actor $actor, string $skillId): void
    {
        $this->commands->dispatch(new DeleteSkillCommand($actor->getKey(), $skillId));
    }
}
