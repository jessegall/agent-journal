<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Events\SkillDeleted;
use Domain\Skills\Resources\SkillResource;
use Domain\Skills\SkillsApi;

#[CommandTest(DeleteSkillCommand::class)]
final class DeleteSkillTest extends EngineTestCase
{
    public function test_the_skill_goes(): void
    {
        $skill = $this->skill();

        $this->recordEvents();

        $this->dispatch(new DeleteSkillCommand($skill->id));

        $this->assertDatabaseCount('skills', 0);
        $this->assertRaised(SkillDeleted::class);
    }

    private function skill(): SkillResource
    {
        $this->actor();

        return $this->domain(SkillsApi::class)->create(CreateSkillData::from([
            'name' => 'Messages',
            'description' => 'Read before answering messages.',
            'body' => '# Messages',
        ]));
    }
}
