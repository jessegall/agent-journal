<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Models\Skill;
use Domain\Skills\SkillsStore;

/**
 * The request that makes a skill required of every agent, or optional.
 */
final class UpdateSkillRequest extends RecordRequest
{
    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'required' => ['required', 'boolean'],
        ];
    }

    /**
     * The change the request asks for.
     */
    public function update(): UpdateSkillData
    {
        return UpdateSkillData::from($this->validated());
    }

    /**
     * The skill the address names; not found when it does not exist.
     */
    public function record(): Skill
    {
        return $this->store(SkillsStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the skill's id.
     */
    protected function routeParameter(): string
    {
        return 'skill';
    }
}
