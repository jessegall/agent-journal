<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Domains\QueryLimit;
use App\Engine\Drivers\Contracts\ProviderHookProtocol;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Updates\UpdateFolder;
use App\Http\Pages\Settings\DeveloperSettingsPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeveloperSettingsPage::class)]
final class DeveloperSettingsPageTest extends EngineTestCase
{
    public function test_in_development_the_section_shows_hot_reload_with_its_default_from_the_environment(): void
    {
        config([
            'app.env' => 'local',
            'journal.developer.hot_reload' => true,
        ]);

        $this->actor();

        $this->get(route('settings.developer'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::Developer->value)
            ->has('section.settings', 3)
            ->where('section.settings.0.key', UpdateFolder::HOT_RELOAD)
            ->where('section.settings.0.value', true)
            ->where('section.settings.0.default', true)
            ->has('sectionGroups.0.links', 4)
            ->where('sectionGroups.0.links.2.href', route('settings.developer'))
            ->where('sectionGroups.0.links.2.isCurrent', true));
    }

    public function test_hot_reload_is_off_by_default(): void
    {
        config(['app.env' => 'local']);

        $this->actor();

        $this->get(route('settings.developer'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('section.settings.0.key', UpdateFolder::HOT_RELOAD)
            ->where('section.settings.0.value', false)
            ->where('section.settings.1.key', QueryLimit::SWITCH)
            ->where('section.settings.2.key', ProviderHookProtocol::SHOW_CONTEXT)
            ->where('section.settings.2.value', false));
    }

    public function test_outside_development_the_section_is_not_found_and_not_linked(): void
    {
        config(['app.env' => 'production']);

        $this->actor();
        $this->withExceptionHandling();

        $this->get(route('settings.developer'))->assertNotFound();

        $this->get(route('settings'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('sectionGroups.0.links', 3));
    }
}
