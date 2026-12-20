<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Http\Data\CreationOptionData;
use App\Http\Data\DialogReferenceData;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Http\Pages\ProfilesIndexPage;
use Domain\Profiles\Resources\ProfileResource;
use Illuminate\Support\Collection;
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
            ->where('frame.actions.primary.dialog.key', DialogReferenceData::to(CreateProfileCommand::class)->key)
            ->where('frame.forms.0.url', route('profiles.store')));
    }

    public function test_the_form_offers_the_models_and_efforts_of_each_driver(): void
    {
        $this->actor();

        $providers = $this->app->make(AccountProviderRegistry::class)->all();
        $models = [];

        foreach ($providers as $provider) {
            foreach ($provider->models() as $model) {
                $models[] = CreationOptionData::under($provider->key(), $model->key(), $model->label())->toArray();
            }
        }

        $this->get(route('profiles.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.forms.0.fields.1.type', 'choice')
            ->where('frame.forms.0.fields.1.value', $providers[0]->key())
            ->has('frame.forms.0.fields.1.options', count($providers))
            ->where('frame.forms.0.fields.2.parentName', 'driver')
            ->where('frame.forms.0.fields.2.options', $models)
            ->where('frame.forms.0.fields.3.value', $providers[0]->defaultEffort()->key())
            ->where('frame.forms.0.fields.4.type', 'markdown')
            ->where(
                'frame.forms.0.fields.4.options',
                fn (Collection $options): bool => $options->contains('value', 'agent.name'),
            ));
    }
}
