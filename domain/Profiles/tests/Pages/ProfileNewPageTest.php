<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Domain\Profiles\Http\Pages\ProfileNewPage;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProfileNewPage::class)]
final class ProfileNewPageTest extends EngineTestCase
{
    use SeedsProfiles;
    use SeedsToolkitImages;

    public function test_the_page_starts_on_the_first_driver_with_everything_allowed(): void
    {
        $this->actor();

        $driver = $this->app->make(AccountProviderRegistry::class)->all()[0];

        $this->get('/profiles/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('detail.component.path', 'components/reader/NewProfile')
            ->where('newProfile.createHref', route('profiles.store'))
            ->where('newProfile.agent.driver', $driver->key())
            ->where('newProfile.agent.model', $driver->models()->all()[0]->key())
            ->where('newProfile.agent.effort', $driver->models()->defaultEffort()->key())
            ->where('newProfile.access.tools', [])
            ->where('newProfile.access.journalTools', [])
            ->where('newProfile.access.folders', [])
            ->where('newProfile.access.canStartAgents', false)
            ->where('newProfile.access.canStartNativeAgents', false)
            ->where('newProfile.image.value', '')
            ->where(
                'newProfile.placeholders',
                fn (Collection $placeholders): bool => $placeholders->contains('value', 'agent.name'),
            )
            ->etc());
    }

    public function test_the_page_names_the_number_the_profile_gets_without_using_it_up(): void
    {
        $this->actor();

        $last = $this->profile();
        $meta = __('profiles.from_profile.with_meta', ['number' => $last->number + 1]);

        foreach (range(1, 2) as $visit) {
            $this->get(route('profiles.new'))->assertInertia(fn (AssertableInertia $page) => $page
                ->where('newProfile.meta', $meta)
                ->etc());
        }

        $this->post(route('profiles.store'), ['name' => 'Next', 'driver' => 'claude', 'model' => 'sonnet']);

        $this->assertSame($last->number + 1, Profile::query()->where('name', 'Next')->sole()->number);
    }

    public function test_the_page_offers_the_named_images_and_none_last(): void
    {
        $this->actor();

        $image = $this->createImage('Web tools', ['search']);

        $this->get(route('profiles.new'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('newProfile.image.options.0.value', $image->id)
            ->where('newProfile.image.options.0.state.label', __('toolkits.image_states.not_built'))
            ->where('newProfile.image.options.1.value', '')
            ->where('newProfile.image.options.1.line', __('profiles.image.no_toolkits'))
            ->etc());
    }
}
