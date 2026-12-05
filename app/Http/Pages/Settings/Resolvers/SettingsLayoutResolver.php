<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings\Resolvers;

use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\ListPage\Data\ListPageLayoutData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\Resolver;
use App\Http\Pages\Settings\SettingsPage;
use App\Http\Pages\Setups\SetupsPage;
use App\Http\View\Settings\SettingRowView;
use App\Http\View\Settings\SettingsGroupView;
use App\Settings\Setting\SettingRegistry;

/**
 * @extends Resolver<ListPageLayoutData>
 */
final class SettingsLayoutResolver extends Resolver
{
    private const string DOMAIN_SWITCH = 'domain_';

    public function __construct(
        private readonly SettingsGroupsResolver $groups,
        private readonly SettingsSectionResolver $section,
        private readonly SetupRequiredResolver $setup,
    ) {}

    public function resolve(): ListPageLayoutData
    {
        $groups = $this->groups->resolve();
        $rows = array_map($this->rowOf(...), $groups);

        if ($groups !== []) {
            $requestLog = route('settings.request-log', absolute: false);
            $requestLogLine = 'The newest requests the journal served';
            $rows[] = $this->row('request-log', 'Request log', $requestLogLine, 'Diagnostics', $requestLog);
            $services = route('settings.services', absolute: false);
            $servicesLine = 'Engine services and agent containers';
            $rows[] = $this->row('services', 'Services', $servicesLine, 'Diagnostics', $services);
            $rows[] = $this->setupsRow();
        }

        $section = $this->section->resolve();
        $selected = $section === '' ? ($groups[0]->key ?? null) : $section;

        return ListPageLayoutData::forRows(
            SettingsPage::TITLE,
            route(SettingsPage::ROUTE, absolute: false),
            $rows,
            $this->emptyNotice(),
            new PageActionSetData(),
            $selected,
        );
    }

    private function emptyNotice(): PageNoticeData
    {
        if ($this->setup->resolve()) {
            $line = 'They show here once the journal has set them up.';

            return new PageNoticeData(Icon::Settings, 'Settings are being set up', $line);
        }

        return new PageNoticeData(Icon::Settings, 'No settings', 'There are no settings available.');
    }

    private function rowOf(SettingsGroupView $group): ListPageItemData
    {
        $name = array_find($group->rows, fn (SettingRowView $row) => $row->key === 'display_name');
        $line = $group->isSwitched ? null : ($name->text ?? $group->description);

        $heading = $group->owner === SettingRegistry::CORE && ! str_starts_with($group->key, self::DOMAIN_SWITCH)
            ? 'This journal'
            : 'Domains';

        $mark = $group->isSwitched && ! $group->isOn ? 'Off' : null;

        $href = route(SettingsPage::GROUP_ROUTE, ['settingGroup' => $group->key], false);

        return $this->row($group->key, $group->label, $line, $heading, $href, $mark);
    }

    /**
     * The row that opens Settings › Setups, a page of its own.
     */
    private function setupsRow(): ListPageItemData
    {
        $href = route(SetupsPage::ROUTE, absolute: false);

        return new ListPageItemData('setups', 'Setups', 'Welcome and feature setups', $href, groupLabel: 'This journal');
    }

    private function row(
        string $key,
        string $label,
        string|null $line,
        string $heading,
        string $href,
        string|null $mark = null,
    ): ListPageItemData {
        return new ListPageItemData(
            $key,
            $label,
            $line,
            $href,
            markLabel: $mark,
            groupLabel: $heading,
        );
    }
}
