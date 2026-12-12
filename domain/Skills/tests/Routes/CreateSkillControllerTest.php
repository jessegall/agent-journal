<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Skills\Http\Controllers\CreateSkillController;

#[Tests(CreateSkillController::class)]
final class CreateSkillControllerTest extends EngineTestCase
{
    public function test_a_post_creates_the_skill_and_goes_back(): void
    {
        $this->actor();

        $this->from(route('skills.index'))->post(route('skills.store'), [
            'name' => 'Rules',
            'description' => 'Read before writing rules.',
            'body' => 'Write rules plainly.',
        ])->assertRedirect(route('skills.index'));

        $this->assertDatabaseHas('skills', ['name' => 'Rules']);
    }

    public function test_a_post_without_its_fields_comes_back_with_errors(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->from(route('skills.index'))->post(route('skills.store'), [])->assertSessionHasErrors('name');

        $this->assertDatabaseCount('skills', 0);
    }
}
