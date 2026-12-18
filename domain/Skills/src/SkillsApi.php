<?php

declare(strict_types=1);

namespace Domain\Skills;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Commands\ReadSkill\ReadSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Dto\SkillReading;
use Domain\Skills\Models\Skill;
use Domain\Skills\Resources\SkillResource;
use Domain\Skills\Support\SkillReadingRecorder;

/**
 * The reads and writes of the Skills domain.
 */
final readonly class SkillsApi implements DomainApi
{
    public function __construct(private CommandBus $commands, private SkillReadingRecorder $readings) {}

    // ----------[ Reads ]----------
    /**
     * The skill with the id, if there is one.
     *
     * @param  string  $id
     * @return Option<SkillResource>
     */
    public function find(string $id): Option
    {
        return Skill::findById($id)->map(static fn(Skill $skill): SkillResource => $skill->asResource());
    }

    /**
     * Returns the skill with the id, and fails when there is none.
     */
    public function findOrFail(string $id): SkillResource
    {
        return Skill::query()->findOrFail($id)->asResource();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a skill for the actor and gives back its resource.
     */
    public function create(CreateSkillData $data): SkillResource
    {
        return $this->commands->dispatch(new CreateSkillCommand($data));
    }

    /**
     * Updates the skill and gives back its resource.
     */
    public function update(string $skillId, UpdateSkillData $data): SkillResource
    {
        return $this->commands->dispatch(new UpdateSkillCommand($skillId, $data));
    }

    /**
     * Records the actor as a reader of the skill, marks the read in the chat of its run, and gives back its resource.
     */
    public function read(string $skillId): SkillResource
    {
        $skill = $this->commands->dispatch(new ReadSkillCommand($skillId));

        $this->readings->offer(SkillReading::of($skill, $skill->body));

        return $skill;
    }

    /**
     * Deletes the skill.
     */
    public function delete(string $skillId): void
    {
        $this->commands->dispatch(new DeleteSkillCommand($skillId));
    }
}
