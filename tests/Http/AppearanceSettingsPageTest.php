<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Settings\Enums\CodeTheme;
use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Pages\Settings\AppearanceSettingsPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AppearanceSettingsPage::class)]
final class AppearanceSettingsPageTest extends EngineTestCase
{
    public function test_the_section_holds_the_theme_and_the_code_theme_with_its_example(): void
    {
        $this->actor();

        $this->get(route('settings.appearance'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::Appearance->value)
            ->where('section.settings.0.key', CodeTheme::SETTING)
            ->where('section.settings.0.value', CodeTheme::IslandsDark->value)
            ->where('installation.codeTheme', CodeTheme::IslandsDark->value)
            ->where('sectionComponent.path', 'pages/settings/partials/ThemeChoice')
            ->where('sectionFooterComponent.path', 'pages/settings/partials/CodeThemeExample'));
    }
}
