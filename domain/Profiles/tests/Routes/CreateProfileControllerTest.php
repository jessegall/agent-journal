<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Http\Controllers\CreateProfileController;

#[Tests(CreateProfileController::class)]
final class CreateProfileControllerTest extends EngineTestCase
{
    public function test_a_post_creates_the_profile_and_goes_back(): void
    {
        $this->actor();

        $this->from(route('profiles.index'))->post(route('profiles.store'), [
            'name' => 'Reviewer',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Review the change.',
        ])->assertRedirect(route('profiles.index'));

        $this->assertDatabaseHas('profiles', ['name' => 'Reviewer']);
    }

    public function test_a_post_without_its_fields_comes_back_with_errors(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->from(route('profiles.index'))->post(route('profiles.store'), [])->assertSessionHasErrors('name');

        $this->assertDatabaseCount('profiles', 0);
    }
}
