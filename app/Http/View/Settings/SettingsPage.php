<?php

declare(strict_types=1);

namespace App\Http\View\Settings;

use App\Http\Loaders\Settings\RequestLogEntryLoader;
use App\Http\Loaders\Settings\RequestLogPageLoader;
use App\Http\Loaders\Settings\ServiceLogLoader;
use App\Http\Loaders\Settings\ServicesLoader;
use App\Settings\SettingsOwnerCheck;
use App\Http\Navigation\Declarations\Loader;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\FormData;
use App\Http\Pages\ListPage\Data\ListPageLayoutData;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Records\Models\SettingsRecord;
use App\Settings\Contracts\SettingsCatalogue;
use App\Settings\CoreSettings;
use App\Settings\Data\SettingGroupData;
use App\Settings\Data\SettingsCatalogueData;
use App\Settings\Data\ToggleGroupAvailabilityData;
use App\Settings\Enums\GroupAvailability;
use App\Settings\Setting\SettingRegistry;
use Illuminate\Http\Request;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Settings page: every owner's settings as groups in the order the page lists them, and the group asked for.
 */
#[TypeScript]
final class SettingsPage extends Data
{
    private const string ROUTE = 'settings.settings';

    private const array ORDER = [
        'general',
        'tasks',
        'plans',
        'documents',
        'sequences',
        'memory',
        'reminders',
        'helpers',
    ];

    private const string DOMAIN_SWITCH = 'domain_';

    /**
     * The key of the group asked for, or '' for the first.
     */
    public readonly string $section;

    public readonly bool $isSetupRequired;

    public readonly string $unavailableLabel;

    public readonly FormData $saveForm;

    public readonly FormData $switchForm;

    public readonly FormData $resetForm;

    public readonly ServiceListLabels $serviceLabels;

    /**
     * @var list<SettingsGroupView>
     */
    #[DataCollectionOf(SettingsGroupView::class)]
    public readonly Lazy|array $groups;

    public readonly Lazy|ListPageLayoutData $layout;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(SettingsCatalogue::class)]
        public readonly SettingsCatalogue $catalogue,
        #[Hidden, FromContainer(CoreSettings::class)]
        public readonly CoreSettings $core,
        #[Hidden, FromContainer(Request::class)]
        public readonly Request $request,
    ) {
        $this->section = $this->request->string('section')->toString();

        $this->isSetupRequired = ! SettingsRecord::isStorageReady();
        $this->unavailableLabel = 'Not shown';
        $this->saveForm = FormData::forAction('save', 'Save setting', route('settings.save', absolute: false));
        $this->switchForm = FormData::forAction('switch', 'Switch group', route('settings.switch', absolute: false));
        $this->resetForm = FormData::forAction('reset', 'Reset to defaults', route('settings.reset', absolute: false));
        $this->serviceLabels = ServiceListLabels::from([
            'engine' => 'engine services',
            'agents' => 'agent containers',
            'updating' => 'Updating',
            'missing' => 'Not reporting',
            'down' => 'down',
            'running' => 'All running',
        ]);
        $this->groups = Lazy::closure($this->groupsForPage(...));
        $this->layout = Lazy::closure($this->resolveLayout(...));
    }

    // ----------[ Resolvers ]----------

    /** @return list<Loader> */
    public static function loaders(): array
    {
        return [
            Loader::make('request-log', RequestLogPageLoader::class)
                ->visibleWhen(SettingsOwnerCheck::class)->onPage(self::ROUTE),
            Loader::make('request-log-entry', RequestLogEntryLoader::class)
                ->visibleWhen(SettingsOwnerCheck::class)->onPage(self::ROUTE),
            Loader::make('services', ServicesLoader::class)
                ->visibleWhen(SettingsOwnerCheck::class)->onPage(self::ROUTE),
            Loader::make('service-log', ServiceLogLoader::class)
                ->visibleWhen(SettingsOwnerCheck::class)->onPage(self::ROUTE),
        ];
    }

    public function title(): string
    {
        return 'Settings';
    }

    /**
     * @return list<SettingsGroupView>
     */
    private function resolveGroups(): array
    {
        if ($this->isSetupRequired) {
            return [];
        }

        $ranked = [];

        foreach ($this->catalogue->everyOwner() as $owner) {
            foreach ($owner->groups as $group) {
                $ranked[] = [
                    $this->rank($owner, $group),
                    $this->viewOf($owner, $group),
                ];
            }
        }

        usort($ranked, fn (array $first, array $second) => $first[0] <=> $second[0]);

        return array_column($ranked, 1);
    }

    /**
     * @return list<SettingsGroupView>
     */
    private function groupsForPage(): array
    {
        return once($this->resolveGroups(...));
    }

    private function resolveLayout(): ListPageLayoutData
    {
        $groups = $this->groupsForPage();
        $rows = array_map($this->rowOf(...), $groups);

        if ($groups !== []) {
            $rows[] = $this->row('request-log', 'Request log', 'The newest requests the journal served', 'Diagnostics');
            $rows[] = $this->row('services', 'Services', 'Engine services and agent containers', 'Diagnostics');
        }

        return ListPageLayoutData::forRows(
            $this->title(),
            route(self::ROUTE, absolute: false),
            $rows,
            $this->emptyNotice(),
            new PageActionSetData(),
            $this->section === '' ? ($groups[0]->key ?? null) : $this->section,
        );
    }

    private function emptyNotice(): PageNoticeData
    {
        if ($this->isSetupRequired) {
            return new PageNoticeData(Icon::Settings, 'Settings are being set up', '');
        }

        return new PageNoticeData(Icon::Settings, 'No settings', 'There are no settings available.');
    }

    private function rowOf(SettingsGroupView $group): ListPageRowData
    {
        $name = array_find($group->rows, fn (SettingRowView $row) => $row->key === 'display_name');
        $line = $group->isSwitched ? null : ($name?->text ?? $group->description);

        $heading = $group->owner === SettingRegistry::CORE && ! str_starts_with($group->key, self::DOMAIN_SWITCH)
            ? 'This journal'
            : 'Domains';

        $mark = $group->isSwitched && ! $group->isOn ? 'Off' : null;

        return $this->row($group->key, $group->label, $line, $heading, $mark);
    }

    private function row(string $key, string $label, string|null $line, string $heading, string|null $mark = null): ListPageRowData
    {
        $href = route(self::ROUTE, ['section' => $key], false);

        return new ListPageRowData(
            $key,
            $label,
            $line,
            $href,
            markLabel: $mark,
            groupLabel: $heading,
        );
    }

    // ----------[ Internals ]----------

    private function viewOf(SettingsCatalogueData $owner, SettingGroupData $group): SettingsGroupView
    {
        $key = $group->identity->key;

        $availability = $group->availability;

        $isSwitched = $availability instanceof ToggleGroupAvailabilityData;

        $isOn = $availability instanceof ToggleGroupAvailabilityData
            && $availability->state === GroupAvailability::Enabled;

        return SettingsGroupView::from([
            'owner' => $owner->owner,
            'revision' => $owner->revision,
            'key' => $key,
            'label' => $group->label,
            'description' => $group->description,
            'isSwitched' => $isSwitched,
            'isOn' => $isOn,
            'rows' => $group->settings,
        ]);
    }

    /**
     * Where a group reads in the order: a Core group by its own key, a domain's switch by its domain's name and any
     * other group by its owner, so a domain's own settings follow its switch.
     */
    private function rank(SettingsCatalogueData $owner, SettingGroupData $group): int
    {
        $key = $group->identity->key;

        $subject = match (true) {
            $owner->owner !== SettingRegistry::CORE => strtolower($owner->owner),
            str_starts_with($key, self::DOMAIN_SWITCH) => substr($key, strlen(self::DOMAIN_SWITCH)),
            default => $key,
        };

        $position = array_search($subject, self::ORDER, true);
        $isSwitched = $group->availability instanceof ToggleGroupAvailabilityData;

        return 2 * $this->orderPosition($position) + ($isSwitched ? 0 : 1);
    }

    private function orderPosition(int|false $position): int
    {
        if ($position !== false) {
            return $position;
        }

        return count(self::ORDER);
    }
}
