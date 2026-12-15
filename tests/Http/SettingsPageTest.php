<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Testing\Attributes\PageTest;
use App\Http\Enums\LinkNoteTone;
use App\Http\Pages\Settings\SettingsPage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Engine\TestDomainTestCase;

#[PageTest(SettingsPage::class)]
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

    public function test_the_sidebar_groups_the_journal_sections_with_the_setups_and_the_domain_sections_with_the_open_one_marked(): void
    {
        $this->actor();

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('sectionGroups', 2)
            ->where('sectionGroups.0.label', __('core.pages.settings.groups.journal'))
            ->has('sectionGroups.0.links', 4)
            ->where('sectionGroups.0.links.0.label', SettingGroup::Agents->label())
            ->where('sectionGroups.0.links.0.href', route('settings'))
            ->where('sectionGroups.0.links.0.isCurrent', true)
            ->where('sectionGroups.0.links.0.note', null)
            ->where('sectionGroups.0.links.1.label', SettingGroup::Instructions->label())
            ->where('sectionGroups.0.links.2.label', SettingGroup::Updates->label())
            ->where('sectionGroups.0.links.3.label', __('core.pages.settings.setups_label'))
            ->where('sectionGroups.0.links.3.href', route('settings.setups'))
            ->where('sectionGroups.0.links.3.isCurrent', false)
            ->where('sectionGroups.1.label', __('core.pages.settings.groups.domains'))
            ->has('sectionGroups.1.links', 3)
            ->where('sectionGroups.1.links.0.label', SettingGroup::Memory->label())
            ->where('sectionGroups.1.links.0.href', route('settings.memory'))
            ->where('sectionGroups.1.links.0.isCurrent', false)
            ->where('sectionGroups.1.links.0.note', __('core.pages.settings.domain_on_note'))
            ->where('sectionGroups.1.links.0.noteTone', LinkNoteTone::Muted->value)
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
