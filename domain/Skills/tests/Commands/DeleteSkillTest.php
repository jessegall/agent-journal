<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Events\SkillDeleted;
use Domain\Skills\Resources\SkillResource;
use Domain\Skills\SkillsDomain;

#[Tests(DeleteSkillCommand::class)]
final class DeleteSkillTest extends EngineTestCase
{
    public function test_the_skill_goes(): void
    {
        $skill = $this->skill();
        $this->recordEvents();

        $this->dispatch(new DeleteSkillCommand($this->actor()->getKey(), $skill->id));

        $this->assertDatabaseCount('skills', 0);
        $this->assertRaised(SkillDeleted::class);
    }

    private function skill(): SkillResource
    {
        return $this->domain(SkillsDomain::class)->create($this->actor(), new CreateSkillData('Messages', 'Read before answering messages.', '# Messages'));
    }
}
