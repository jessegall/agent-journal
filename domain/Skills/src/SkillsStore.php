<?php

declare(strict_types=1);

namespace Domain\Skills;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ListQuery;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Commands\ReadSkill\ReadSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Models\Skill;
use Domain\Skills\Resources\SkillResource;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;

/**
 * The reads and writes of the Skills domain.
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
     * Returns the skill with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Skill
    {
        return Skill::query()->withId($id)->firstOrFail();
    }

    /**
     * Every skill, newest number first, for a list page to page.
     *
     * @return ListQuery<Skill>
     */
    public function listQuery(): ListQuery
    {
        return new ListQuery(Skill::query()->newestNumberFirst());
    }

    /**
     * The skills every agent must read, oldest number first.
     *
     * @return Collection<int, Skill>
     */
    public function requiredSkills(): Collection
    {
        return Skill::query()->required()->oldestNumberFirst()->get();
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
        return $this->commands->dispatch(new UpdateSkillCommand(
            $actor->getKey(),
            $skillId,
            $data,
        ));
    }

    /**
     * Records the actor as a reader of the skill and gives back its resource.
     */
    public function read(Actor $actor, string $skillId): SkillResource
    {
        return $this->commands->dispatch(new ReadSkillCommand($actor->getKey(), $skillId));
    }

    /**
     * Deletes the skill.
     */
    public function delete(Actor $actor, string $skillId): void
    {
        $this->commands->dispatch(new DeleteSkillCommand($actor->getKey(), $skillId));
    }
}
