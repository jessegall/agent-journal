<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Pages\Settings\AppearanceSettingsPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AppearanceSettingsPage::class)]
final class AppearanceSettingsPageTest extends EngineTestCase
{
    public function test_the_section_shows_its_picker_and_no_setting_of_the_server(): void
    {
        $this->actor();

        $this->get(route('settings.appearance'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::Appearance->value)
            ->has('section.settings', 0)
            ->where('sectionComponent.path', 'pages/settings/partials/Appearance'));
    }
}
