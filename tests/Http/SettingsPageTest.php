<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Testing\Attributes\Tests;
use App\Http\Pages\Settings\SettingsPage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Engine\TestDomainTestCase;

#[Tests(SettingsPage::class)]
final class SettingsPageTest extends TestDomainTestCase
{
    public function test_the_settings_open_on_the_agents_section_with_only_its_settings(): void
    {
        $this->actor();

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::Agents->value)
            ->where('section.title', SettingGroup::Agents->label())
            ->where('section.line', SettingGroup::Agents->line())
            ->where('section.settings', self::holdsOnlyAgents(...))
            ->where('sectionComponent', null)
            ->where('changedLine', trans_choice('core.pages.settings.changed_line', 0))
            ->where('searchLabel', __('core.pages.settings.search_label'))
            ->where('noMatchText', __('core.pages.settings.no_match_text'))
            ->where('emptyText', __('core.pages.settings.empty_text')));
    }

    public function test_the_sidebar_links_every_section_in_its_order_then_the_setups_with_the_open_one_marked(): void
    {
        $this->actor();

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('sectionLinks', count(SettingGroup::cases()) + 1)
            ->where('sectionLinks.0.label', SettingGroup::Agents->label())
            ->where('sectionLinks.0.href', route('settings'))
            ->where('sectionLinks.0.isCurrent', true)
            ->where('sectionLinks.1.label', SettingGroup::Memory->label())
            ->where('sectionLinks.1.href', route('settings.memory'))
            ->where('sectionLinks.1.isCurrent', false)
            ->where('sectionLinks.6.label', __('core.pages.settings.setups_label'))
            ->where('sectionLinks.6.href', route('settings.setups'))
            ->where('sectionLinks.6.isCurrent', false)
            ->etc());
    }

    /**
     * Whether the section holds settings, every one of them an agents setting.
     *
     * @param  Collection<int, array<string, mixed>>  $settings
     * @return bool
     */
    private static function holdsOnlyAgents(Collection $settings): bool
    {
        return $settings->pluck('group')->unique()->values()->all() === [SettingGroup::Agents->value];
    }
}
