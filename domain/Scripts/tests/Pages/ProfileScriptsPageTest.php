<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Scripts\Http\Pages\ProfileScriptsPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(ProfileScriptsPage::class)]
final class ProfileScriptsPageTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_the_creator_sees_the_scripts_of_the_profile_and_makes_one(): void
    {
        $this->actor();

        $profile = $this->profile();

        $this->post(route('scripts.create'), [
            'name' => 'For the profile',
            'source' => "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
            'binding' => $this->bindingOf($profile->id),
        ])->assertRedirect();

        $this->get(route('profiles.scripts', $profile->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', 'scripts')
            ->has('scripts.items', 1)
            ->where('scripts.items.0.label', 'For the profile')
            ->etc());
    }

    public function test_another_user_makes_one_too(): void
    {
        $this->actor();

        $profile = $this->profile();

        $this->actor();

        $this->post(route('scripts.create'), [
            'name' => 'By another user',
            'source' => "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
            'binding' => $this->bindingOf($profile->id),
        ])->assertRedirect();

        $this->get(route('profiles.scripts', $profile->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('scripts.items.0.label', 'By another user')
            ->etc());
    }

    /**
     * The profile written as a record a script belongs to.
     */
    private function bindingOf(string $profileId): string
    {
        $record = RecordReference::of(Profile::query()->findOrFail($profileId));

        return "{$record->type}:{$record->id}";
    }
}
