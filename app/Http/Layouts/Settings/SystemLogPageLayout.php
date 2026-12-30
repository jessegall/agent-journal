<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\SystemLog\Events\SystemLogEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\SystemLogData;
use App\Http\Data\SystemLogItemData;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Pages\Settings\SystemLogDataResolver;
use App\Http\Pages\Settings\SystemLogEntriesResolver;
use App\Http\Pages\Settings\SystemLogSettingsPage;
use App\Http\Screens\Attributes\ParentPage;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The page object of the System log section of the settings: what the journal logged, with the details of one entry in
 * the panel beside them.
 */
#[ParentPage(SystemLogSettingsPage::class)]
abstract class SystemLogPageLayout extends SettingGroupPageLayout
{
    /**
     * The filters, the search and the words around the entries.
     */
    #[DataResolver(SystemLogDataResolver::class)]
    public ClosureLazy|SystemLogData $systemLog;

    /**
     * The newest entries, read again when something is logged.
     *
     * @var LiveProp|list<SystemLogItemData>
     */
    #[DataCollectionOf(SystemLogItemData::class)]
    #[DataResolver(SystemLogEntriesResolver::class, reloadSignals: [SystemLogEvent::class])]
    public LiveProp|array $logEntries;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        return $this->sectionOf(SettingGroup::SystemLog);
    }

    /**
     * The address of the system log alone, whose link the sidebar marks and where the panel closes to.
     */
    #[Override]
    final protected function openHref(): string
    {
        return route('settings.system-log');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(
            PageComponentData::ofPage(SystemLogSettingsPage::class, 'pages/settings/partials/SystemLog'),
        );
    }
}
