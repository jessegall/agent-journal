<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Policies;

use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Mcp\Tools\DeleteSkillTool;
use Domain\Skills\Mcp\Tools\UpdateSkillTool;
use Domain\Skills\Policies\SkillPolicy;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SkillPolicy::class)]
final class SkillPolicyTest extends EngineTestCase
{
    use AssertsRecordOwners;

    public function test_a_skill_is_changed_by_its_owners_and_the_agents_below_them(): void
    {
        $this->assertPassedDown(
            UpdateSkillTool::class,
            fn (): array => Arr::only($this->newSkill(), ['skill', 'body']),
        );
    }

    public function test_an_agent_deletes_no_skill_of_another(): void
    {
        $this->assertRefusesStrangers(DeleteSkillTool::class, fn (): array => Arr::only($this->newSkill(), ['skill']));
    }

    /**
     * A skill of who acts, and words for a change of it.
     *
     * @return array<string, string>
     */
    private function newSkill(): array
    {
        $name = (string) Str::ulid();
        $data = CreateSkillData::new(name: $name, description: 'Read before a trial.', body: '# Trial');

        return [
            'skill' => $this->dispatch(new CreateSkillCommand($data))->id,
            'body' => '# Another trial',
        ];
    }
}
