<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Sources;

use App\Engine\Settings\Data\SettingData;
use App\Engine\Settings\Enums\SettingGroup;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Layouts\Settings\JournalSectionRegistry;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Pages\Contracts\SettingsSection;
use App\Http\Pages\Settings\SettingSearchSectionData;
use App\Http\Pages\Settings\SettingSearchSectionsResolver;
use App\Http\Spotlight\Contracts\SpotlightSource;
use App\Http\Spotlight\Data\SpotlightItemData;
use App\Http\Spotlight\Enums\SpotlightType;
use App\Http\Support\OwnerCheck;
use Override;

/**
 * The sections of the settings the user may open, and each setting in them. A section is also found by the names of
 * its settings.
 */
final readonly class SettingSpotlight implements SpotlightSource
{
    public function __construct(
        private SettingSearchSectionsResolver $searched,
        private JournalSectionRegistry $sections,
        private OwnerCheck $owner,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(): array
    {
        $searched = array_values(array_filter($this->searched->resolve(), $this->isOpen(...)));
        $more = [...$this->sections->diagnostics(), ...$this->sections->closing()];
        $perSection = array_map($this->settingsOf(...), $searched);

        return [
            ...array_map($this->sectionOf(...), $searched),
            ...array_map($this->addedSectionOf(...), $this->sections->added()),
            ...array_map($this->ownSectionOf(...), array_keys($more), $more),
            ...array_merge(...$perSection),
        ];
    }

    /**
     * The line that opens the section.
     */
    private function sectionOf(SettingSearchSectionData $section): SpotlightItemData
    {
        $names = array_column($section->settings, 'label');

        return SpotlightItemData::of(SpotlightType::Setting, $this->opening($section->title, $section->href), $names);
    }

    /**
     * Whether the user may open the section: the page of an extension is only for an owner.
     */
    private function isOpen(SettingSearchSectionData $section): bool
    {
        $extensions = route('settings.extensions');

        return $this->owner->passes() || ! str_starts_with($section->href, $extensions);
    }

    /**
     * The line that opens one of the journal's own sections that the search leaves out.
     */
    private function ownSectionOf(string $routeName, SettingGroup $group): SpotlightItemData
    {
        $item = $this->opening($group->label(), route($routeName, absolute: false));

        return SpotlightItemData::of(SpotlightType::Setting, $item);
    }

    /**
     * The line that opens a section a domain adds.
     */
    private function addedSectionOf(SettingsSection $section): SpotlightItemData
    {
        $item = $this->opening($section->label(), route($section->routeName(), absolute: false));

        return SpotlightItemData::of(SpotlightType::Setting, $item);
    }

    /**
     * A line for each setting of the section, which names the section at its right.
     *
     * @param  SettingSearchSectionData  $section
     * @return list<SpotlightItemData>
     */
    private function settingsOf(SettingSearchSectionData $section): array
    {
        $place = __('core.spotlight.setting_in', ['section' => $section->title]);

        return array_map(
            fn (SettingData $setting): SpotlightItemData => SpotlightItemData::of(
                SpotlightType::Setting,
                $this->opening($setting->label, $section->href),
                [$setting->description],
            )->placedIn($place),
            $section->settings,
        );
    }

    /**
     * The item that opens the address under this name.
     */
    private function opening(string $label, string $address): MenuItemData
    {
        $visit = PageActionData::visit($label, $address)->withIcon(Icon::Settings);

        return MenuItemData::fromPageActionData($visit);
    }
}
