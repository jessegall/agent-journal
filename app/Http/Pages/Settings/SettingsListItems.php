<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\Settings\Resolvers\SettingsGroupsResolver;
use App\Http\Pages\Settings\Resolvers\SettingsSectionResolver;
use App\Http\Pages\Settings\Resolvers\SetupRequiredResolver;
use App\Http\Pages\Setups\SetupsPage;
use App\Http\View\Settings\SettingItemView;
use App\Http\View\Settings\SettingsGroupView;
use App\Settings\Setting\SettingRegistry;

/**
 * The rows the Settings list shows: each group of settings, and the diagnostics and setups pages beside them.
 */
final class SettingsListItems
{
    private const string DOMAIN_SWITCH = 'domain_';

    public function __construct(
        private readonly SettingsGroupsResolver $groups,
        private readonly SettingsSectionResolver $section,
        private readonly SetupRequiredResolver $setup,
    ) {}

    /**
     * A row per group of settings, then the request log, the services, the setups and the system once any group is
     * there.
     *
     * @return list<ListPageItemData>
     */
    public function records(): array
    {
        $groups = $this->groups->resolve();
        $records = array_map($this->itemOf(...), $groups);

        if ($groups !== []) {
            $requestLog = route('settings.request-log', absolute: false);
            $requestLogLine = 'The newest requests the journal served';
            $records[] = $this->item('request-log', 'Request log', $requestLogLine, 'Diagnostics', $requestLog);
            $services = route('settings.services', absolute: false);
            $servicesLine = 'Engine services and agent containers';
            $records[] = $this->item('services', 'Services', $servicesLine, 'Diagnostics', $services);
            $records[] = $this->setupsItem();
            $system = route('settings.system', absolute: false);
            $records[] = $this->item('system', 'System', 'Factory reset', 'This journal', $system);
        }

        return $records;
    }

    /**
     * The section shown, or the first group of settings when the page opens on none.
     */
    public function selectedKey(): string|null
    {
        $section = $this->section->resolve();

        if ($section === '') {
            return $this->groups->resolve()[0]->key ?? null;
        }

        return $section;
    }

    public function emptyNotice(): PageNoticeData
    {
        if ($this->setup->resolve()) {
            $line = 'They show here once the journal has set them up.';

            return new PageNoticeData(Icon::Settings, 'Settings are being set up', $line);
        }

        return new PageNoticeData(Icon::Settings, 'No settings', 'There are no settings available.');
    }

    private function itemOf(SettingsGroupView $group): ListPageItemData
    {
        $name = array_find($group->items, fn (SettingItemView $item) => $item->key === 'display_name');
        $line = $group->isSwitched ? null : ($name->text ?? $group->description);

        $heading = $group->owner === SettingRegistry::CORE && ! str_starts_with($group->key, self::DOMAIN_SWITCH)
            ? 'This journal'
            : 'Domains';

        $mark = $group->isSwitched && ! $group->isOn ? 'Off' : null;

        $href = route(SettingsPage::GROUP_ROUTE, ['settingGroup' => $group->key], false);

        return $this->item($group->key, $group->label, $line, $heading, $href, $mark);
    }

    /**
     * The row that opens Settings › Setups, a page of its own.
     */
    private function setupsItem(): ListPageItemData
    {
        $href = route(SetupsPage::ROUTE, absolute: false);

        return ListPageItemData::from([
            'key' => 'setups',
            'label' => 'Setups',
            'line' => 'Welcome and feature setups',
            'href' => $href,
            'groupLabel' => 'This journal',
        ]);
    }

    private function item(
        string $key,
        string $label,
        string|null $line,
        string $heading,
        string $href,
        string|null $mark = null,
    ): ListPageItemData {
        return ListPageItemData::from([
            'key' => $key,
            'label' => $label,
            'line' => $line,
            'href' => $href,
            'markLabel' => $mark,
            'groupLabel' => $heading,
        ]);
    }
}
