<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Enums\PageData;
use App\Http\Layouts\ListPage\ListPageLayout;
use App\Http\Loaders\Settings\ServiceLogLoader;
use App\Http\Navigation\Declarations\Loader;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\FormData;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ItemQuery;
use App\Http\Pages\Settings\Resolvers\OlderRequestsResolver;
use App\Http\Pages\Settings\Resolvers\OpenedRequestResolver;
use App\Http\Pages\Settings\Resolvers\RequestLogFiltersResolver;
use App\Http\Pages\Settings\Resolvers\RequestLogResolver;
use App\Http\Pages\Settings\Resolvers\ServiceReportsResolver;
use App\Http\Pages\Settings\Resolvers\SettingsGroupsResolver;
use App\Http\Pages\Settings\Resolvers\SettingsSectionResolver;
use App\Http\Pages\Settings\Resolvers\SettingsServiceGroupResolver;
use App\Http\Pages\Settings\Resolvers\SettingsServiceResolver;
use App\Http\Pages\Settings\Resolvers\SetupRequiredResolver;
use App\Http\Requests\Log\Data\RequestLogEntryData;
use App\Http\Requests\Log\Data\RequestLogPageData;
use App\Http\Requests\Log\Data\RequestLogPageInput;
use App\Http\Requests\Services\Data\ServicesPageData;
use App\Http\Requests\Services\Enums\ServiceGroup;
use App\Http\Settings\SettingsOwnerCheck;
use App\Http\View\Settings\ServiceListLabels;
use App\Http\View\Settings\SettingsGroupView;
use Illuminate\Support\Collection;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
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
        'settings.service-group',
        'settings.service',
    ];

    public const string TITLE = 'Settings';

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
    public ClosureLazy|ServiceListLabels $serviceLabels {
        get => Lazy::closure($this->serviceListLabels(...));
    }

    /**
     * @param  ClosureLazy|list<SettingsGroupView>  $groups
     * @param  LiveProp|list<ServicesPageData>|null  $serviceReports  every group of services while their section is
     *                                                                open
     */
    public function __construct(
        #[Resolver(SettingsSectionResolver::class)]
        public readonly string $section,
        #[Resolver(SettingsServiceGroupResolver::class)]
        public readonly ClosureLazy|ServiceGroup $serviceGroup,
        #[Resolver(SettingsServiceResolver::class)]
        public readonly string $service,
        #[Resolver(SetupRequiredResolver::class)]
        public readonly bool $isSetupRequired,
        #[DataCollectionOf(SettingsGroupView::class), Resolver(SettingsGroupsResolver::class)]
        public readonly ClosureLazy|array $groups,
        #[DataCollectionOf(ServicesPageData::class), Resolver(ServiceReportsResolver::class, live: [PageData::Services])]
        public readonly LiveProp|array|null $serviceReports,
        #[Resolver(RequestLogResolver::class, live: [PageData::RequestLog])]
        public readonly LiveProp|RequestLogPageData|null $requestLog,
        #[Resolver(RequestLogFiltersResolver::class)]
        public readonly ClosureLazy|RequestLogPageInput|null $requestLogFilters,
        #[Resolver(OlderRequestsResolver::class)]
        public readonly OptionalProp|RequestLogPageData|null $olderRequests,
        #[Resolver(OpenedRequestResolver::class)]
        public readonly ClosureLazy|RequestLogEntryData|null $openedRequest,
        #[Hidden, FromContainer(SettingsListItems::class)]
        public readonly SettingsListItems $listItems,
    ) {}

    /**
     * @return list<Loader>
     */
    public static function loaders(): array
    {
        return [
            Loader::make('service-log', ServiceLogLoader::class)
                ->visibleWhen(SettingsOwnerCheck::class)->onPage(...self::ROUTES),
        ];
    }

    public function title(): string
    {
        return self::TITLE;
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    /**
     * @return ItemQuery<ListPageItemData>
     */
    protected function query(): ItemQuery
    {
        return ItemQuery::of($this->listItems->records());
    }

    protected function itemsOf(Collection $items): array
    {
        return array_values($items->all());
    }

    protected function emptyNotice(): PageNoticeData
    {
        return $this->listItems->emptyNotice();
    }

    protected function selectedKey(): string|null
    {
        return $this->listItems->selectedKey();
    }

    private function serviceListLabels(): ServiceListLabels
    {
        return ServiceListLabels::from([
            'engine' => 'engine services',
            'agents' => 'agent containers',
            'updating' => 'Updating',
            'missing' => 'Not reporting',
            'down' => 'down',
            'running' => 'All running',
        ]);
    }
}
