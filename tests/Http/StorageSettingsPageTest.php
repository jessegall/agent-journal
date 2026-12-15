<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Testing\Attributes\PageTest;
use App\Http\Pages\Settings\StorageSettingsPage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Engine\TestDomainTestCase;

#[PageTest(StorageSettingsPage::class)]
final class StorageSettingsPageTest extends TestDomainTestCase
{
    public function test_the_storage_section_shows_only_its_settings_with_their_values(): void
    {
        $this->actor();

        $this->get(route('settings.storage'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::Storage->value)
            ->where('section.title', SettingGroup::Storage->label())
            ->where('section.settings', self::holdsOnlyBoxes(...))
            ->where('sectionGroups.1.links.2.isCurrent', true)
            ->etc());
    }

    /**
     * Whether the section holds only the box label prefix, with its line, its unit and its default in words.
     *
     * @param  Collection<int, array<string, mixed>>  $settings
     * @return bool
     */
    private static function holdsOnlyBoxes(Collection $settings): bool
    {
        $setting = $settings->sole();

        return $setting['key'] === 'boxes.label_prefix'
            && $setting['group'] === SettingGroup::Storage->value
            && $setting['value'] === 'Box'
            && $setting['description'] === 'Comes before every box label.'
            && $setting['unit'] === 'text'
            && $setting['defaultText'] === 'Box text';
    }
}
