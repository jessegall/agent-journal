<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Docker\Data\MachineCapacity;
use App\Domains\DomainRegistry;
use App\Http\Attributes\ResolvedBy;
use App\Http\Enums\PageData;
use App\Http\Layouts\ListPage\ListPageLayout;
use App\Http\ListPage\ItemQuery;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\FormData;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\Settings\Resolvers\FactoryResetPendingDataResolver;
use App\Http\Pages\Settings\Resolvers\MachineCapacityDataResolver;
use App\Http\Pages\Settings\Resolvers\OlderRequestsDataResolver;
use App\Http\Pages\Settings\Resolvers\OpenedRequestDataResolver;
use App\Http\Pages\Settings\Resolvers\RequestLogDataResolver;
use App\Http\Pages\Settings\Resolvers\RequestLogFiltersDataResolver;
use App\Http\Pages\Settings\Resolvers\ServiceLogDataResolver;
use App\Http\Pages\Settings\Resolvers\ServiceReportsDataResolver;
use App\Http\Pages\Settings\Resolvers\SettingsGroupsDataResolver;
use App\Http\Pages\Settings\Resolvers\SettingsSectionDataResolver;
use App\Http\Pages\Settings\Resolvers\SettingsServiceDataResolver;
use App\Http\Pages\Settings\Resolvers\SettingsServiceGroupDataResolver;
use App\Http\Pages\Settings\Resolvers\SetupRequiredDataResolver;
use App\Http\Pages\Setups\SetupsPage;
use App\Http\Requests\Log\Data\OlderRequestsData;
use App\Http\Requests\Log\Data\RequestLogEntryData;
use App\Http\Requests\Log\Data\RequestLogPageData;
use App\Http\Requests\Log\Data\RequestLogPageInput;
use App\Http\Requests\Services\Data\ServiceLogData;
use App\Http\Requests\Services\Data\ServicesPageData;
use App\Http\Requests\Services\Enums\ServiceGroup;
use App\Http\Requests\Settings\SettingsRequest;
use App\Http\View\Settings\ServiceListLabel;
use App\Http\View\Settings\SettingItemView;
use App\Http\View\Settings\SettingsGroupView;
use App\Settings\ResourceLimitCatalogue;
use App\Settings\Setting\SettingRegistry;
use Illuminate\Support\Collection;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Inertia\ScrollProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Settings page: every owner's settings as groups in the order the page lists them, and the group asked for.
 *
 * @extends ListPageLayout<ListPageItemData>
 */
#[TypeScript]
final class SettingsPage extends ListPageLayout
{
    public const string COMPONENT = 'settings/Index';

    public const string ROUTE = 'settings.settings';

    public const string GROUP_ROUTE = 'settings.group';

    /**
     * Every address of the Settings page: its first section, a group of settings, the services, the request log, a group
     * of services and a service's log.
     */
    public const array ROUTES = [
        self::ROUTE,
        self::GROUP_ROUTE,
        'settings.services',
        'settings.request-log',
        'settings.request-entry',
        'settings.service-group',
        'settings.service',
    ];

    public const string TITLE = 'Settings';

    private const string DOMAIN_SWITCH = 'domain_';

    #[Ulid]
    #[Computed]
    public string|null $openedRequestId {
        get => $this->request->openedRequestId();
    }

    #[Computed]
    public string $unavailableLabel {
        get => 'Not shown';
    }

    #[Computed]
    public ClosureLazy|FormData $saveForm {
        get => Lazy::closure(fn () => FormData::forAction('save', 'Save setting', route('settings.save', absolute: false)));
    }

    #[Computed]
    public ClosureLazy|FormData $switchForm {
        get => Lazy::closure(fn () => FormData::forAction('switch', 'Switch group', route('settings.switch', absolute: false)));
    }

    #[Computed]
    public ClosureLazy|FormData $resetForm {
        get => Lazy::closure(fn () => FormData::forAction('reset', 'Reset to defaults', route('settings.reset', absolute: false)));
    }

    #[Computed]
    public ClosureLazy|ServiceListLabel $serviceLabels {
        get => Lazy::closure($this->serviceListLabels(...));
    }

    #[Computed]
    public ClosureLazy|FactoryResetText|null $factoryReset {
        get => $this->factoryResetForSection();
    }

    #[Computed]
    public ClosureLazy|MachineCapacity|null $machineCapacity {
        get => $this->capacityForSection();
    }

    /**
     * @param  ClosureLazy|list<SettingsGroupView>  $groups
     * @param  ScrollProp<OlderRequestsData|null>|OlderRequestsData|null  $olderRequests
     * @param  LiveProp|list<ServicesPageData>|null  $serviceReports  every group of services while their section is
     *                                                                open
     */
    public function __construct(
        #[ResolvedBy(SettingsSectionDataResolver::class)]
        public readonly string $section,
        #[ResolvedBy(SettingsServiceGroupDataResolver::class)]
        public readonly ClosureLazy|ServiceGroup $serviceGroup,
        #[ResolvedBy(SettingsServiceDataResolver::class)]
        public readonly string $service,
        #[ResolvedBy(ServiceLogDataResolver::class)]
        public readonly OptionalProp|ServiceLogData|null $serviceLog,
        #[ResolvedBy(SetupRequiredDataResolver::class)]
        public readonly bool $isSetupRequired,
        #[DataCollectionOf(SettingsGroupView::class), ResolvedBy(SettingsGroupsDataResolver::class)]
        public readonly ClosureLazy|array $groups,
        #[DataCollectionOf(ServicesPageData::class), ResolvedBy(ServiceReportsDataResolver::class, invalidatedBy: [PageData::Services])]
        public readonly LiveProp|array|null $serviceReports,
        #[ResolvedBy(RequestLogDataResolver::class, invalidatedBy: [PageData::RequestLog])]
        public readonly LiveProp|RequestLogPageData|null $requestLog,
        #[ResolvedBy(RequestLogFiltersDataResolver::class)]
        public readonly ClosureLazy|RequestLogPageInput|null $requestLogFilters,
        #[ResolvedBy(OlderRequestsDataResolver::class, scrollIdentity: 'id')]
        public readonly ScrollProp|OlderRequestsData|null $olderRequests,
        #[ResolvedBy(OpenedRequestDataResolver::class)]
        public readonly OptionalProp|RequestLogEntryData|null $openedRequest,
        #[Hidden, FromContainer(SettingsRequest::class)]
        public readonly SettingsRequest $request,
        #[Hidden, FromContainer(SettingsGroupsDataResolver::class)]
        public readonly SettingsGroupsDataResolver $groupReader,
        #[ResolvedBy(FactoryResetPendingDataResolver::class, invalidatedBy: [
            PageData::InstallationUpdate,
            PageData::Services,
        ])]
        public readonly LiveProp|bool|null $factoryResetPending,
        #[Hidden, FromContainer(DomainRegistry::class)]
        public readonly DomainRegistry $domains,
        #[Hidden, FromContainer(MachineCapacityDataResolver::class)]
        public readonly MachineCapacityDataResolver $capacity,
    ) {}

    public function title(): string
    {
        return self::TITLE;
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    private function capacityForSection(): ClosureLazy|null
    {
        if ($this->isOutsideSystemSection()) {
            return null;
        }

        return Lazy::closure($this->capacity->resolve(...));
    }

    private function factoryResetForSection(): ClosureLazy|null
    {
        if ($this->isOutsideSystemSection()) {
            return null;
        }

        return Lazy::closure($this->factoryResetLabels(...));
    }

    private function factoryResetLabels(): FactoryResetText
    {
        return FactoryResetText::from([
            'heading' => 'System',
            'headingDescription' => __('settings.system_description'),
            'group' => 'Danger zone',
            'title' => 'Factory reset',
            'description' => 'Wipes all data and starts the journal fresh',
            'action' => 'Reset',
            'question' => 'Reset the journal?',
            'warning' => 'All data is wiped for good and the journal starts fresh',
            'cancel' => 'Cancel',
            'confirm' => 'Reset the journal',
            'requestedTitle' => 'Resetting the journal',
            'requestedDescription' => 'This page opens the first setup when it is done',
        ]);
    }

    /**
     * @return ItemQuery<ListPageItemData>
     */
    protected function query(): ItemQuery
    {
        return ItemQuery::of($this->listItems());
    }

    protected function itemsOf(Collection $items): array
    {
        return array_values($items->all());
    }

    /**
     * A row per group of settings, then the request log, the services, the setups and the system once any group is
     * there.
     *
     * @return list<ListPageItemData>
     */
    private function listItems(): array
    {
        $groups = $this->groupReader->resolve();
        $descriptions = $this->domains->switchDescriptions();

        $listed = array_filter($groups, fn (SettingsGroupView $group) => $group->key !== ResourceLimitCatalogue::GROUP);
        $records = $this->listedGroups($listed, $descriptions);

        if ($this->hasGroups($groups)) {
            $requestLog = route('settings.request-log', absolute: false);
            $requestLogLine = 'The newest requests the journal served';
            $records[] = $this->item('request-log', 'Request log', $requestLogLine, 'Diagnostics', $requestLog);
            $services = route('settings.services', absolute: false);
            $servicesLine = 'Engine services and agent containers';
            $records[] = $this->item('services', 'Services', $servicesLine, 'Diagnostics', $services);
            $records[] = $this->setupsItem();
            $system = route('settings.system', absolute: false);
            $records[] = $this->item('system', 'System', 'Resources and factory reset', 'This journal', $system);
        }

        return $records;
    }

    /**
     * The section shown, or the first group of settings when the page opens on none.
     */
    protected function selectedKey(): string|null
    {
        $section = $this->section;

        if (! $this->hasSection($section)) {
            return $this->groupReader->resolve()[0]->key ?? null;
        }

        return $section;
    }

    protected function emptyNotice(): PageNoticeData
    {
        if ($this->isSetupRequired()) {
            $line = 'They show here once the journal has set them up.';

            return new PageNoticeData(Icon::Settings, 'Settings are being set up', $line);
        }

        return new PageNoticeData(Icon::Settings, 'No settings', 'There are no settings available.');
    }

    /**
     * @param  array<array-key, SettingsGroupView>  $groups
     * @param  array<string, string>  $descriptions
     * @return list<ListPageItemData>
     */
    private function listedGroups(array $groups, array $descriptions): array
    {
        $items = array_map(
            fn (SettingsGroupView $group) => $this->itemOf($group, $descriptions[$group->key] ?? null),
            $groups,
        );

        return array_values($items);
    }

    private function itemOf(SettingsGroupView $group, string|null $description = null): ListPageItemData
    {
        $name = array_find($group->items, fn (SettingItemView $item) => $item->key === 'display_name');
        $line = $group->isSwitched ? $description : ($name->text ?? $group->description);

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

    private function serviceListLabels(): ServiceListLabel
    {
        return ServiceListLabel::from([
            'engine' => 'engine services',
            'agents' => 'agent containers',
            'updating' => 'Updating',
            'missing' => 'Not reporting',
            'down' => 'down',
            'running' => 'All running',
        ]);
    }

    /** @phpstan-assert-if-true !array{} $groups */
    private function hasGroups(mixed $groups): bool
    {
        return $groups !== [];
    }

    /** @phpstan-assert-if-true !'' $section */
    private function hasSection(mixed $section): bool
    {
        return $section !== '';
    }

    private function isOutsideSystemSection(): bool
    {
        return $this->section !== 'system';
    }

    private function isSetupRequired(): bool
    {
        return (bool) ($this->isSetupRequired);
    }
}
