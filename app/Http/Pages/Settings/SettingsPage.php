<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Contracts\LivePageProps;
use App\Http\Enums\PageData;
use App\Http\Layouts\ListPage\ListPageLayout;
use App\Http\Loaders\Settings\RequestLogEntryLoader;
use App\Http\Loaders\Settings\RequestLogPageLoader;
use App\Http\Loaders\Settings\ServiceLogLoader;
use App\Http\Loaders\Settings\ServicesLoader;
use App\Http\Navigation\Declarations\Loader;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\FormData;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ItemQuery;
use App\Http\Pages\Settings\Resolvers\SettingsGroupsResolver;
use App\Http\Pages\Settings\Resolvers\SettingsSectionResolver;
use App\Http\Pages\Settings\Resolvers\SettingsServiceGroupResolver;
use App\Http\Pages\Settings\Resolvers\SettingsServiceResolver;
use App\Http\Pages\Settings\Resolvers\SetupRequiredResolver;
use App\Http\Requests\Services\Enums\ServiceGroup;
use App\Http\Settings\SettingsOwnerCheck;
use App\Http\View\Settings\ServiceListLabels;
use App\Http\View\Settings\SettingsGroupView;
use Illuminate\Support\Collection;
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
        #[Hidden, FromContainer(SettingsListItems::class)]
        public readonly SettingsListItems $listItems,
        #[Hidden, FromContainer(LivePageProps::class)]
        public readonly LivePageProps $live,
    ) {}

    /**
     * @return list<Loader>
     */
    public static function loaders(): array
    {
        return [
            Loader::make('request-log', RequestLogPageLoader::class)
                ->visibleWhen(SettingsOwnerCheck::class)->onPage(...self::ROUTES),
            Loader::make('request-log-entry', RequestLogEntryLoader::class)
                ->visibleWhen(SettingsOwnerCheck::class)->onPage(...self::ROUTES),
            Loader::make('services', ServicesLoader::class)
                ->visibleWhen(SettingsOwnerCheck::class)->onPage(...self::ROUTES),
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

    /**
     * The services and the request log keep their data current while their section is open.
     *
     * @return array<string, mixed>
     */
    public function with(): array
    {
        $data = match ($this->section) {
            'services' => PageData::Services,
            'request-log' => PageData::RequestLog,
            default => null,
        };

        if ($data === null) {
            return parent::with();
        }

        return [
            ...parent::with(),
            $data->value => $this->live->version($data),
        ];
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
