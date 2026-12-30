<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use Domain\Profiles\Http\Controllers\CreateProfileController;
use Domain\Profiles\Models\Profile;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateProfileController::class)]
final class CreateProfileControllerTest extends EngineTestCase
{
    use SeedsToolkitImages;

    public function test_a_post_creates_the_profile_as_filled_in_and_opens_its_page(): void
    {
        $this->actor();

        $image = $this->createImage('Web tools', ['search']);

        $response = $this->from(route('profiles.new'))->post(route('profiles.store'), [
            'name' => 'Reviewer',
            'driver' => 'claude',
            'model' => 'sonnet',
            'effort' => 'high',
            'brief' => 'Review the change.',
            'toolkitImageId' => $image->id,
            'access' => [
                'tools' => ['shell'],
                'folders' => ['docs'],
                'canStartAgents' => true,
            ],
            'requirements' => [
                [
                    'name' => 'Tests',
                    'command' => 'composer test',
                ],
            ],
        ]);

        $profile = Profile::query()->where('name', 'Reviewer')->sole();

        $response->assertRedirect(route('profiles.show', $profile->id));

        $this->assertSame('Review the change.', $profile->brief);
        $this->assertSame($image->id, $profile->toolkit_image_id->getOrElse(''));
        $this->assertSame(['docs'], $profile->access->folders);
        $this->assertTrue($profile->access->canStartAgents);
        $this->assertSame('composer test', $profile->requirements[0]->command);
    }

    public function test_a_name_is_all_that_is_filled_in(): void
    {
        $this->actor();

        $this->post(route('profiles.store'), [
            'name' => 'Reviewer',
            'driver' => 'claude',
            'model' => 'sonnet',
            'brief' => '',
            'toolkitImageId' => '',
        ])->assertSessionHasNoErrors();

        $profile = Profile::query()->where('name', 'Reviewer')->sole();

        $this->assertSame('', $profile->brief);
        $this->assertTrue($profile->toolkit_image_id->isEmpty());
    }

    public function test_a_post_without_a_name_goes_back_to_the_page_with_the_words_of_its_field(): void
    {
        $this->actor();

        $this->withExceptionHandling();

        $this->from(route('profiles.new'))
            ->post(route('profiles.store'), [
                'name' => '',
                'driver' => 'claude',
                'model' => 'sonnet',
            ])
            ->assertRedirect(route('profiles.new'))
            ->assertSessionHasErrors(['name' => __('profiles.frontend.new_profile.name_needed')]);

        $this->assertDatabaseCount('profiles', 0);
    }

    public function test_an_image_that_does_not_exist_comes_back_as_an_error_of_its_field(): void
    {
        $this->actor();

        $this->withExceptionHandling();

        $this->from(route('profiles.new'))->post(route('profiles.store'), [
            'name' => 'Reviewer',
            'driver' => 'claude',
            'model' => 'sonnet',
            'toolkitImageId' => Str::lower((string) Str::ulid()),
        ])->assertSessionHasErrors('toolkitImageId');

        $this->assertDatabaseCount('profiles', 0);
    }

    public function test_a_driver_the_journal_does_not_run_comes_back_as_an_error_of_its_field(): void
    {
        $this->actor();

        $this->withExceptionHandling();

        $this->from(route('profiles.index'))->post(route('profiles.store'), [
            'name' => 'Reviewer',
            'driver' => 'unknown',
            'model' => 'sonnet',
            'brief' => 'Review the change.',
        ])->assertSessionHasErrors('driver');

        $this->assertDatabaseCount('profiles', 0);
    }
}
