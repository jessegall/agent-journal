<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Http\Pages\ProfileScriptsPage;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Inertia\Testing\AssertableInertia;

#[Tests(ProfileScriptsPage::class)]
final class ProfileScriptsPageTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_the_creator_sees_the_scripts_of_the_profile_and_may_make_one(): void
    {
        $this->actor();

        $profile = $this->profile();

        $this->post(route('scripts.create'), [
            'name' => 'For the profile',
            'source' => "ON Journal.Agents.Hooks.StopRequested\n  STOP\nEND\n",
            'binding' => $this->bindingOf($profile->id),
        ])->assertRedirect();

        $this->get(route('profiles.scripts', $profile->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', 'scripts')
            ->has('scripts.scripts', 1)
            ->where('scripts.scripts.0.label', 'For the profile')
            ->where('scripts.canCreate', true)
            ->etc());
    }

    public function test_another_user_sees_no_way_to_make_one(): void
    {
        $this->actor();

        $profile = $this->profile();

        $this->actor();

        $this->get(route('profiles.scripts', $profile->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('scripts.canCreate', false)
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
