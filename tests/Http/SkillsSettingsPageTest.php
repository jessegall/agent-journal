<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Testing\Attributes\EngineTest;
use App\Http\Pages\Settings\SkillsSettingsPage;
use Inertia\Testing\AssertableInertia;
use Tests\Engine\TestDomainTestCase;

#[EngineTest(SkillsSettingsPage::class)]
final class SkillsSettingsPageTest extends TestDomainTestCase
{
    public function test_the_skills_section_shows_its_title_and_no_settings_while_no_domain_declares_one(): void
    {
        $this->actor();

        $this->get(route('settings.skills'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::Skills->value)
            ->where('section.title', SettingGroup::Skills->label())
            ->where('section.line', SettingGroup::Skills->line())
            ->has('section.settings', 0)
            ->where('emptyText', __('core.pages.settings.empty_text'))
            ->where('sectionLinks.2.isCurrent', true)
            ->etc());
    }
}
