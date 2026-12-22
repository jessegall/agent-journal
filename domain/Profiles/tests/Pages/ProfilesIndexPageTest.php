<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Http\Data\DialogReferenceData;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Http\Pages\ProfilesIndexPage;
use Domain\Profiles\Resources\ProfileResource;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ProfilesIndexPage::class)]
final class ProfilesIndexPageTest extends EngineTestCase
{
    public function test_the_profiles_show_newest_number_first(): void
    {
        $this->profile();

        $newest = $this->profile();

        $this->get('/profiles')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Profiles')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    private function profile(): ProfileResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateProfileCommand(
                CreateProfileData::new(
                    name: 'Worker',
                    driver: new ClaudeAccountProvider(),
                    model: 'sonnet',
                    brief: 'Write the code the task asks for.',
                ),
            ),
        );
    }

    public function test_the_page_and_its_empty_state_offer_its_new_action(): void
    {
        $this->actor();

        $this->get(route('profiles.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.ways.0.line', __('profiles.landing.way_line'))
            ->where('frame.actions.primary.href', route('profiles.new'))
            ->where('frame.actions.primary.dialog', null)
            ->where('frame.forms', []));
    }

    public function test_the_dialog_of_a_new_profile_is_gone(): void
    {
        $this->actor();

        $this->assertDialogNotFound(route('profiles.index'), DialogReferenceData::to(CreateProfileCommand::class));
    }
}
