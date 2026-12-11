<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Http\Controllers\UpdateProfileController;
use Domain\Profiles\ProfilesStore;

#[Tests(UpdateProfileController::class)]
final class UpdateProfileControllerTest extends EngineTestCase
{
    public function test_a_post_saves_the_profile_and_goes_back(): void
    {
        $profile = $this->domain(ProfilesStore::class)->create($this->actor(), new CreateProfileData('Reviewer', 'claude', 'sonnet', 'Reads.'));
        $fields = ['name' => 'Reviewer', 'program' => 'codex', 'model' => 'gpt', 'brief' => 'Reads code.'];

        $response = $this->from("/profiles/{$profile->id}")->post("/profiles/{$profile->id}", $fields);

        $response->assertRedirect("/profiles/{$profile->id}")->assertInertiaFlash('notice', $profile->savedNotice());
        $this->assertDatabaseHas('profiles', ['id' => $profile->id, 'program' => 'codex', 'model' => 'gpt']);
    }

    public function test_a_post_without_a_name_comes_back_with_errors(): void
    {
        $profile = $this->domain(ProfilesStore::class)->create($this->actor(), new CreateProfileData('Reviewer', 'claude', 'sonnet', 'Reads.'));
        $this->withExceptionHandling();

        $this->from("/profiles/{$profile->id}")->post("/profiles/{$profile->id}", [])->assertSessionHasErrors('name');
    }
}
