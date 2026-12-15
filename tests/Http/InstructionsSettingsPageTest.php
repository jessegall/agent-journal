<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Testing\Attributes\PageTest;
use App\Http\Pages\Settings\InstructionsSettingsPage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Engine\TestDomainTestCase;

#[PageTest(InstructionsSettingsPage::class)]
final class InstructionsSettingsPageTest extends TestDomainTestCase
{
    public function test_the_instructions_section_shows_only_its_settings_and_is_marked_in_the_sidebar(): void
    {
        $this->actor();

        $this->get(route('settings.instructions'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::Instructions->value)
            ->where('section.title', SettingGroup::Instructions->label())
            ->where('section.settings', self::holdsOnlyInstructions(...))
            ->where('sectionGroups.0.links.1.isCurrent', true)
            ->etc());
    }

    /**
     * Whether the section holds settings, every one of them an instructions setting.
     *
     * @param  Collection<int, array<string, mixed>>  $settings
     * @return bool
     */
    private static function holdsOnlyInstructions(Collection $settings): bool
    {
        return $settings->pluck('group')->unique()->values()->all() === [SettingGroup::Instructions->value];
    }
}
