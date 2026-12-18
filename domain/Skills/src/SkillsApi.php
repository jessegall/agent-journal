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
use Domain\Skills\Data\SkillReadingData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Models\Skill;
use Domain\Skills\Resources\SkillResource;
use Domain\Skills\Support\SkillReadingRecorder;
use Spatie\LaravelData\Optional;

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
        return Skill::findById($id)->map(static fn (Skill $skill): SkillResource => $skill->asResource());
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
    public function create(string $name, string $description, string $body, bool $isRequired = false): SkillResource
    {
        $data = CreateSkillData::from(
            [
                'name' => $name,
                'description' => $description,
                'body' => $body,
                'isRequired' => $isRequired,
            ],
        );

        return $this->commands->dispatch(new CreateSkillCommand($data));
    }

    /**
     * Updates the skill and gives back its resource.
     */
    public function update(
        string $skillId,
        string|Optional $name = new Optional(),
        string|Optional $description = new Optional(),
        string|Optional $body = new Optional(),
        bool|Optional $isRequired = new Optional(),
    ): SkillResource {
        $data = UpdateSkillData::from(
            [
                'name' => $name,
                'description' => $description,
                'body' => $body,
                'isRequired' => $isRequired,
            ],
        );

        return $this->commands->dispatch(new UpdateSkillCommand($skillId, $data));
    }

    /**
     * Records the actor as a reader of the skill, marks the read in the chat of its run, and gives back its resource.
     */
    public function read(string $skillId): SkillResource
    {
        $skill = $this->commands->dispatch(new ReadSkillCommand($skillId));

        $this->readings->offer(SkillReadingData::of($skill, $skill->body));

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
