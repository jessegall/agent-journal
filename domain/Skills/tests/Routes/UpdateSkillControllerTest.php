<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Http\Controllers\UpdateSkillController;
use Domain\Skills\Models\Skill;
use Domain\Skills\SkillsStore;

#[Tests(UpdateSkillController::class)]
final class UpdateSkillControllerTest extends EngineTestCase
{
    public function test_a_post_makes_the_skill_required_and_goes_back(): void
    {
        $skill = $this->domain(SkillsStore::class)->create($this->actor(), new CreateSkillData('Messages', 'Read before answering.', 'Reply first.'));

        $response = $this->from("/skills/{$skill->id}")->post("/skills/{$skill->id}?required=1");

        $required = Skill::query()->findOrFail($skill->id)->asResource();
        $response->assertRedirect("/skills/{$skill->id}")->assertInertiaFlash('notice', $required->requiredNotice());
        $this->assertTrue($required->isRequired);
    }
}
