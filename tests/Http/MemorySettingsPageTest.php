<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Pages\Settings\MemorySettingsPage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;

#[PageTest(MemorySettingsPage::class)]
final class MemorySettingsPageTest extends EngineTestCase
{
    public function test_the_memory_section_shows_only_its_settings_and_is_marked_in_the_sidebar(): void
    {
        $this->actor();

        $this->get(route('settings.memory'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::Memory->value)
            ->where('section.title', SettingGroup::Memory->label())
            ->where('section.line', SettingGroup::Memory->line())
            ->where('section.settings', self::holdsOnlyMemory(...))
            ->where('sectionGroups.1.links.0.isCurrent', true)
            ->where('sectionGroups.0.links.0.isCurrent', false)
            ->etc());
    }

    /**
     * Whether the section holds settings, every one of them a memory setting.
     *
     * @param  Collection<int, array<string, mixed>>  $settings
     * @return bool
     */
    private static function holdsOnlyMemory(Collection $settings): bool
    {
        return $settings->pluck('group')->unique()->values()->all() === [SettingGroup::Memory->value];
    }
}
